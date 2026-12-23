<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * API REST para el TPV de la tienda.
 *
 * El espacio de nombres empieza por «wc-» para que WooCommerce autentique las peticiones con sus
 * claves REST (las mismas que ya usa el TPV). También valen las contraseñas de aplicación.
 */
class GPI_Rest {

    const NS = 'wc-gpi/v1';

    public function init() {
        add_action( 'rest_api_init', [ $this, 'rutas' ] );
    }

    public function rutas() {
        $this->ruta( '/info', 'GET', 'info' );
        $this->ruta( '/pedidos', 'GET', 'lista' );
        $this->ruta( '/pedidos', 'POST', 'crear' );
        $this->ruta( '/pedidos/(?P<id>\d+)', 'GET', 'detalle' );
        $this->ruta( '/pedidos/(?P<id>\d+)/estado', 'POST', 'cambiar_estado' );
        $this->ruta( '/pedidos/(?P<id>\d+)/pagado', 'POST', 'marcar_pagado' );
        // Lo que comparte el TPV para no llevar dos webs distintas con datos separados.
        $this->ruta( '/stock', 'POST', 'subir_stock' );
        $this->ruta( '/ventas', 'POST', 'subir_venta' );
    }

    private function ruta( $path, $method, $callback ) {
        register_rest_route( self::NS, $path, [
            'methods'             => $method,
            'callback'            => [ $this, $callback ],
            'permission_callback' => [ $this, 'permiso' ],
        ] );
    }

    public function permiso() {
        return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
    }

    public function info() {
        $item = function ( $e ) {
            return [ 'id' => (int) $e->id, 'nombre' => $e->nombre, 'color' => $e->color, 'slug' => $e->slug ?? '' ];
        };
        return [
            'version'   => GPI_VERSION,
            'estados'   => array_map( $item, GPI_Database::get_estados( true ) ),
            'etiquetas' => array_map( $item, GPI_Database::get_etiquetas( true ) ),
        ];
    }

    public function lista( WP_REST_Request $r ) {
        $args = [
            'search'   => sanitize_text_field( (string) $r['buscar'] ),
            'per_page' => min( 100, max( 1, (int) ( $r['cuantos'] ?: 100 ) ) ),
            'paged'    => max( 1, (int) ( $r['pagina'] ?: 1 ) ),
        ];
        // «abiertos» deja fuera los que ya se entregaron o cancelaron.
        if ( $r['abiertos'] ) {
            $args['excluir_estado_ids'] = [];
            foreach ( GPI_Database::get_estados( false ) as $e ) {
                if ( in_array( $e->slug, [ 'entregado', 'cancelado' ], true ) ) {
                    $args['excluir_estado_ids'][] = (int) $e->id;
                }
            }
        }
        return array_map( [ $this, 'datos' ], GPI_Database::get_pedidos( $args ) );
    }

    public function detalle( WP_REST_Request $r ) {
        $pedido = GPI_Database::get_pedido( (int) $r['id'] );
        if ( ! $pedido ) {
            return $this->no_encontrado();
        }
        $out              = $this->datos( $pedido );
        $out['historial'] = array_map( function ( $h ) {
            return [ 'fecha' => $h->fecha, 'estado' => $h->estado_nombre, 'nota' => (string) $h->nota, 'usuario' => (string) $h->usuario ];
        }, GPI_Database::get_historial( $pedido->id ) );
        return $out;
    }

    public function crear( WP_REST_Request $r ) {
        $solicitante = sanitize_text_field( (string) $r['solicitante'] );
        $descripcion = sanitize_textarea_field( (string) $r['descripcion'] );
        $presupuesto = round( (float) $r['presupuesto'], 2 );
        if ( '' === $solicitante || '' === $descripcion || $presupuesto < 0 ) {
            return new WP_Error( 'gpi_datos', 'Faltan el cliente o la descripción, o el presupuesto no es válido.', [ 'status' => 400 ] );
        }
        $data = [
            'solicitante' => $solicitante,
            'descripcion' => $descripcion,
            'presupuesto' => $presupuesto,
            'notas'       => (string) $r['notas'],
            'telefono'    => (string) $r['telefono'],
            'email'       => (string) $r['email'],
            'etiqueta_id' => absint( $r['etiqueta_id'] ),
        ];
        // Dos altas a la vez pueden pedir el mismo número: se reintenta.
        for ( $i = 0; $i < 3; $i++ ) {
            $data['numero'] = GPI_Pedido::generar_numero();
            $id             = GPI_Database::insert_pedido( $data );
            if ( $id ) {
                return $this->datos( GPI_Database::get_pedido( $id ) );
            }
        }
        return new WP_Error( 'gpi_alta', 'No se pudo crear el pedido.', [ 'status' => 500 ] );
    }

    public function cambiar_estado( WP_REST_Request $r ) {
        $pedido = GPI_Database::get_pedido( (int) $r['id'] );
        if ( ! $pedido ) {
            return $this->no_encontrado();
        }
        $estado = GPI_Database::get_estado( absint( $r['estado_id'] ) );
        if ( ! $estado || ! $estado->activo ) {
            return new WP_Error( 'gpi_estado', 'Estado no válido.', [ 'status' => 400 ] );
        }
        if ( ! GPI_Database::update_estado( $pedido->id, $estado->id, (string) $r['nota'] ) ) {
            return new WP_Error( 'gpi_estado', 'No se pudo cambiar el estado.', [ 'status' => 500 ] );
        }
        return $this->detalle( $r );
    }

    /** El TPV manda el stock de todos los artículos modificados de una vez. */
    public function subir_stock( WP_REST_Request $r ) {
        $items = $r['items'];
        if ( ! is_array( $items ) ) {
            return new WP_Error( 'gpi_stock', 'Faltan los artículos.', [ 'status' => 400 ] );
        }
        GPI_Database::upsert_stock( $items );
        return [ 'recibidos' => count( $items ) ];
    }

    /** El TPV manda un tique a la vez; repetir el mismo id no lo duplica. */
    public function subir_venta( WP_REST_Request $r ) {
        $v = $r->get_json_params();
        if ( empty( $v['id'] ) ) {
            return new WP_Error( 'gpi_venta', 'Falta el identificador del tique.', [ 'status' => 400 ] );
        }
        GPI_Database::upsert_venta( $v );
        return [ 'ok' => true ];
    }

    public function marcar_pagado( WP_REST_Request $r ) {
        $pedido = GPI_Database::get_pedido( (int) $r['id'] );
        if ( ! $pedido ) {
            return $this->no_encontrado();
        }
        if ( ! GPI_Database::update_pedido( $pedido->id, [ 'pagado' => $r['pagado'] ? 1 : 0 ] ) ) {
            return new WP_Error( 'gpi_pago', 'No se pudo cambiar el pago.', [ 'status' => 500 ] );
        }
        return $this->detalle( $r );
    }

    private function no_encontrado() {
        return new WP_Error( 'gpi_no_existe', 'Pedido no encontrado.', [ 'status' => 404 ] );
    }

    private function datos( $p ) {
        return [
            'id'          => (int) $p->id,
            'numero'      => $p->numero,
            'solicitante' => $p->solicitante,
            'descripcion' => $p->descripcion,
            'notas'       => (string) $p->notas,
            'telefono'    => $p->telefono,
            'email'       => $p->email,
            'presupuesto' => number_format( (float) $p->presupuesto, 2, '.', '' ),
            'pagado'      => (bool) $p->pagado,
            'estado_id'   => (int) $p->estado_id,
            'estado'      => (string) $p->estado_nombre,
            'color'       => (string) ( $p->estado_color ?? '' ),
            'etiqueta'    => (string) ( $p->etiqueta_nombre ?? '' ),
            'wc_customer_id' => (int) ( $p->wc_customer_id ?? 0 ),
            'wc_product_id'  => (int) ( $p->wc_product_id ?? 0 ),
            'creado_en'   => $p->creado_en,
            'seguimiento' => GPI_Pedido::get_tracking_url( $p->numero ),
        ];
    }
}
