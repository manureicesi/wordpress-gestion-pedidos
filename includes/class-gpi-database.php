<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class GPI_Database {

    // ── PEDIDOS ────────────────────────────────────────────────────────────

    public static function get_pedidos( $args = [] ) {
        global $wpdb;
        $defaults = [
            'estado_id'          => null,
            'etiqueta_id'        => null,
            'excluir_estado_ids' => [],
            'search'             => '',
            'per_page'           => 20,
            'paged'              => 1,
            'orderby'            => 'creado_en',
            'order'              => 'DESC',
        ];
        $args   = wp_parse_args( $args, $defaults );
        $offset = ( $args['paged'] - 1 ) * $args['per_page'];

        $where  = '1=1';
        $values = [];

        if ( ! empty( $args['estado_id'] ) ) {
            $where    .= ' AND p.estado_id = %d';
            $values[]  = $args['estado_id'];
        }
        if ( ! empty( $args['etiqueta_id'] ) ) {
            $where    .= ' AND p.etiqueta_id = %d';
            $values[]  = $args['etiqueta_id'];
        }
        if ( ! empty( $args['excluir_estado_ids'] ) ) {
            $ids         = array_map( 'absint', (array) $args['excluir_estado_ids'] );
            $holders     = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
            $where      .= " AND p.estado_id NOT IN ($holders)";
            foreach ( $ids as $eid ) {
                $values[] = $eid;
            }
        }
        if ( ! empty( $args['search'] ) ) {
            $where    .= ' AND (p.numero LIKE %s OR p.solicitante LIKE %s OR p.descripcion LIKE %s)';
            $like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[]  = $like;
            $values[]  = $like;
            $values[]  = $like;
        }

        $allowed_order  = [ 'ASC', 'DESC' ];
        $allowed_fields = [ 'creado_en', 'actualizado_en', 'numero', 'solicitante', 'estado_id' ];
        $order   = in_array( strtoupper( $args['order'] ),   $allowed_order,  true ) ? strtoupper( $args['order'] ) : 'DESC';
        $orderby = in_array( $args['orderby'], $allowed_fields, true ) ? 'p.' . $args['orderby'] : 'p.creado_en';

        $sql = "SELECT p.*, e.nombre AS estado_nombre, e.color AS estado_color, e.slug AS estado_slug,
                       u.display_name AS creador_nombre,
                       et.nombre AS etiqueta_nombre, et.color AS etiqueta_color,
                       wc.display_name AS wc_customer_nombre, prod.post_title AS wc_product_nombre
                FROM {$wpdb->prefix}gpi_pedidos p
                LEFT JOIN {$wpdb->prefix}gpi_estados e ON p.estado_id = e.id
                LEFT JOIN {$wpdb->users} u ON p.creado_por = u.ID
                LEFT JOIN {$wpdb->prefix}gpi_etiquetas et ON p.etiqueta_id = et.id
                LEFT JOIN {$wpdb->users} wc ON p.wc_customer_id = wc.ID
                LEFT JOIN {$wpdb->posts} prod ON p.wc_product_id = prod.ID
                WHERE $where
                ORDER BY $orderby $order
                LIMIT %d OFFSET %d";

        $values[] = $args['per_page'];
        $values[] = $offset;

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, ...$values );
        }

        return $wpdb->get_results( $sql );
    }

    public static function get_all_pedidos_for_export( $args = [] ) {
        global $wpdb;
        $defaults = [
            'estado_id'          => null,
            'etiqueta_id'        => null,
            'excluir_estado_ids' => [],
            'search'             => '',
            'orderby'            => 'creado_en',
            'order'              => 'DESC',
        ];
        $args   = wp_parse_args( $args, $defaults );
        $where  = '1=1';
        $values = [];

        if ( ! empty( $args['estado_id'] ) ) {
            $where    .= ' AND p.estado_id = %d';
            $values[]  = $args['estado_id'];
        }
        if ( ! empty( $args['etiqueta_id'] ) ) {
            $where    .= ' AND p.etiqueta_id = %d';
            $values[]  = $args['etiqueta_id'];
        }
        if ( ! empty( $args['excluir_estado_ids'] ) ) {
            $ids     = array_map( 'absint', (array) $args['excluir_estado_ids'] );
            $holders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
            $where  .= " AND p.estado_id NOT IN ($holders)";
            foreach ( $ids as $eid ) {
                $values[] = $eid;
            }
        }
        if ( ! empty( $args['search'] ) ) {
            $where    .= ' AND (p.numero LIKE %s OR p.solicitante LIKE %s OR p.descripcion LIKE %s)';
            $like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[]  = $like;
            $values[]  = $like;
            $values[]  = $like;
        }

        $allowed_order  = [ 'ASC', 'DESC' ];
        $allowed_fields = [ 'creado_en', 'actualizado_en', 'numero', 'solicitante', 'estado_id' ];
        $order   = in_array( strtoupper( $args['order'] ),   $allowed_order,  true ) ? strtoupper( $args['order'] ) : 'DESC';
        $orderby = in_array( $args['orderby'], $allowed_fields, true ) ? 'p.' . $args['orderby'] : 'p.creado_en';

        $sql = "SELECT p.*, e.nombre AS estado_nombre, et.nombre AS etiqueta_nombre
                FROM {$wpdb->prefix}gpi_pedidos p
                LEFT JOIN {$wpdb->prefix}gpi_estados e ON p.estado_id = e.id
                LEFT JOIN {$wpdb->prefix}gpi_etiquetas et ON p.etiqueta_id = et.id
                WHERE $where
                ORDER BY $orderby $order";

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare( $sql, ...$values );
        }

        return $wpdb->get_results( $sql );
    }

    public static function count_pedidos( $args = [] ) {
        global $wpdb;
        $where  = '1=1';
        $values = [];

        if ( ! empty( $args['estado_id'] ) ) {
            $where    .= ' AND estado_id = %d';
            $values[]  = $args['estado_id'];
        }
        if ( ! empty( $args['etiqueta_id'] ) ) {
            $where    .= ' AND etiqueta_id = %d';
            $values[]  = $args['etiqueta_id'];
        }
        if ( ! empty( $args['excluir_estado_ids'] ) ) {
            $ids     = array_map( 'absint', (array) $args['excluir_estado_ids'] );
            $holders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
            $where  .= " AND estado_id NOT IN ($holders)";
            foreach ( $ids as $eid ) {
                $values[] = $eid;
            }
        }
        if ( ! empty( $args['search'] ) ) {
            $where    .= ' AND (numero LIKE %s OR solicitante LIKE %s OR descripcion LIKE %s)';
            $like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[]  = $like; $values[] = $like; $values[] = $like;
        }

        $sql = "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_pedidos WHERE $where";
        if ( ! empty( $values ) ) $sql = $wpdb->prepare( $sql, ...$values );
        return (int) $wpdb->get_var( $sql );
    }

    public static function get_pedido( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT p.*, e.nombre AS estado_nombre, e.color AS estado_color, e.slug AS estado_slug,
                    u.display_name AS creador_nombre,
                    et.nombre AS etiqueta_nombre, et.color AS etiqueta_color,
                    wc.display_name AS wc_customer_nombre, prod.post_title AS wc_product_nombre
             FROM {$wpdb->prefix}gpi_pedidos p
             LEFT JOIN {$wpdb->prefix}gpi_estados e ON p.estado_id = e.id
             LEFT JOIN {$wpdb->users} u ON p.creado_por = u.ID
             LEFT JOIN {$wpdb->prefix}gpi_etiquetas et ON p.etiqueta_id = et.id
             LEFT JOIN {$wpdb->users} wc ON p.wc_customer_id = wc.ID
             LEFT JOIN {$wpdb->posts} prod ON p.wc_product_id = prod.ID
             WHERE p.id = %d", $id
        ) );
    }

    public static function get_pedido_by_numero( $numero ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT p.*, e.nombre AS estado_nombre, e.color AS estado_color, e.slug AS estado_slug
             FROM {$wpdb->prefix}gpi_pedidos p
             LEFT JOIN {$wpdb->prefix}gpi_estados e ON p.estado_id = e.id
             WHERE p.numero = %s", sanitize_text_field( $numero )
        ) );
    }

    public static function insert_pedido( $data ) {
        global $wpdb;
        $result = $wpdb->insert( $wpdb->prefix . 'gpi_pedidos', [
            'numero'         => $data['numero'],
            'solicitante'    => sanitize_text_field( $data['solicitante'] ),
            'descripcion'    => sanitize_textarea_field( $data['descripcion'] ),
            'estado_id'      => 1,
            'etiqueta_id'    => isset( $data['etiqueta_id'] ) && $data['etiqueta_id'] > 0 ? absint( $data['etiqueta_id'] ) : null,
            'notas'          => isset( $data['notas'] ) ? sanitize_textarea_field( $data['notas'] ) : '',
            'presupuesto'    => isset( $data['presupuesto'] ) ? floatval( $data['presupuesto'] ) : 0,
            'pagado'         => isset( $data['pagado'] ) ? (int) $data['pagado'] : 0,
            'telefono'       => isset( $data['telefono'] ) ? sanitize_text_field( $data['telefono'] ) : '',
            'email'          => isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '',
            'wc_customer_id' => isset( $data['wc_customer_id'] ) && $data['wc_customer_id'] > 0 ? absint( $data['wc_customer_id'] ) : null,
            'wc_product_id'  => isset( $data['wc_product_id'] ) && $data['wc_product_id'] > 0 ? absint( $data['wc_product_id'] ) : null,
            'creado_por'     => get_current_user_id(),
        ] );
        if ( $result ) {
            $id = $wpdb->insert_id;
            self::add_historial( $id, 1, 'Pedido creado' );
            return $id;
        }
        if ( $wpdb->last_error ) {
            error_log( 'GPI insert_pedido error: ' . $wpdb->last_error );
        }
        return false;
    }

    public static function update_estado( $pedido_id, $estado_id, $nota = '' ) {
        global $wpdb;
        $updated = $wpdb->update(
            $wpdb->prefix . 'gpi_pedidos',
            [ 'estado_id' => absint( $estado_id ) ],
            [ 'id'        => absint( $pedido_id ) ]
        );
        if ( $updated !== false ) {
            self::add_historial( $pedido_id, $estado_id, $nota );
            return true;
        }
        return false;
    }

    public static function update_pedido( $id, $data ) {
        global $wpdb;
        $update = [];
        if ( isset( $data['solicitante'] ) ) {
            $update['solicitante'] = sanitize_text_field( $data['solicitante'] );
        }
        if ( isset( $data['descripcion'] ) ) {
            $update['descripcion'] = sanitize_textarea_field( $data['descripcion'] );
        }
        if ( isset( $data['notas'] ) ) {
            $update['notas'] = sanitize_textarea_field( $data['notas'] );
        }
        if ( isset( $data['presupuesto'] ) ) {
            $update['presupuesto'] = floatval( $data['presupuesto'] );
        }
        if ( isset( $data['pagado'] ) ) {
            $update['pagado'] = (int) $data['pagado'];
        }
        if ( isset( $data['telefono'] ) ) {
            $update['telefono'] = sanitize_text_field( $data['telefono'] );
        }
        if ( isset( $data['email'] ) ) {
            $update['email'] = sanitize_email( $data['email'] );
        }
        if ( array_key_exists( 'etiqueta_id', $data ) ) {
            $update['etiqueta_id'] = ( $data['etiqueta_id'] > 0 ) ? absint( $data['etiqueta_id'] ) : null;
        }
        if ( array_key_exists( 'wc_customer_id', $data ) ) {
            $update['wc_customer_id'] = ( $data['wc_customer_id'] > 0 ) ? absint( $data['wc_customer_id'] ) : null;
        }
        if ( array_key_exists( 'wc_product_id', $data ) ) {
            $update['wc_product_id'] = ( $data['wc_product_id'] > 0 ) ? absint( $data['wc_product_id'] ) : null;
        }
        if ( empty( $update ) ) {
            return false;
        }
        $update['actualizado_en'] = current_time( 'mysql' );
        $result = $wpdb->update(
            $wpdb->prefix . 'gpi_pedidos',
            $update,
            [ 'id' => absint( $id ) ]
        );
        if ( $result === false && $wpdb->last_error ) {
            error_log( 'GPI update_pedido error: ' . $wpdb->last_error );
        }
        return $result !== false;
    }

    public static function search_solicitantes( $q ) {
        global $wpdb;
        $like = '%' . $wpdb->esc_like( $q ) . '%';
        $historial = $wpdb->get_results( $wpdb->prepare(
            "SELECT solicitante, telefono, email, wc_customer_id, MAX(creado_en) AS ultimo
             FROM {$wpdb->prefix}gpi_pedidos
             WHERE solicitante LIKE %s
             GROUP BY solicitante, telefono, email, wc_customer_id
             ORDER BY ultimo DESC
             LIMIT 10",
            $like
        ) );
        // Los de la tienda primero: son el dato «de verdad», el historial puede llevar erratas repetidas.
        $clientes = array_map( function ( $c ) {
            $c->ultimo = null;
            return $c;
        }, self::search_wc_clientes( $q ) );

        $vistos = [];
        $out    = [];
        foreach ( array_merge( $clientes, $historial ) as $c ) {
            $clave = $c->wc_customer_id ? 'wc' . $c->wc_customer_id : $c->solicitante . '|' . $c->email;
            if ( isset( $vistos[ $clave ] ) ) {
                continue;
            }
            $vistos[ $clave ] = true;
            $out[]            = $c;
        }
        return array_slice( $out, 0, 10 );
    }

    /** Clientes de la tienda (WooCommerce) que coinciden por nombre, email o teléfono. */
    public static function search_wc_clientes( $q ) {
        if ( ! function_exists( 'wc_get_customer_id_by_user' ) && ! class_exists( 'WooCommerce' ) ) {
            return [];
        }
        $comun = [ 'number' => 8, 'fields' => [ 'ID', 'display_name', 'user_email' ] ];
        $por_nombre = get_users( array_merge( $comun, [ 'search' => '*' . $q . '*', 'search_columns' => [ 'display_name', 'user_email', 'user_login' ] ] ) );
        $por_telefono = get_users( array_merge( $comun, [
            'meta_query' => [ [ 'key' => 'billing_phone', 'value' => $q, 'compare' => 'LIKE' ] ],
        ] ) );

        $vistos = [];
        $out    = [];
        foreach ( array_merge( $por_nombre, $por_telefono ) as $u ) {
            if ( isset( $vistos[ $u->ID ] ) ) {
                continue;
            }
            $vistos[ $u->ID ] = true;
            $out[]            = (object) [
                'solicitante'    => $u->display_name,
                'telefono'       => get_user_meta( $u->ID, 'billing_phone', true ),
                'email'          => $u->user_email,
                'wc_customer_id' => $u->ID,
            ];
        }
        return $out;
    }

    /** Productos de la tienda (WooCommerce) que coinciden con la búsqueda. */
    public static function search_wc_productos( $q ) {
        if ( ! function_exists( 'wc_get_products' ) ) {
            return [];
        }
        $productos = wc_get_products( [ 'search' => $q, 'limit' => 10, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ] );
        return array_map( function ( $p ) {
            return [
                'id'     => $p->get_id(),
                'nombre' => $p->get_name(),
                'precio' => (float) $p->get_price(),
            ];
        }, $productos );
    }

    public static function delete_pedido( $id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'gpi_historial', [ 'pedido_id' => absint( $id ) ] );
        return $wpdb->delete( $wpdb->prefix . 'gpi_pedidos', [ 'id' => absint( $id ) ] );
    }

    // ── HISTORIAL ─────────────────────────────────────────────────────────

    public static function add_historial( $pedido_id, $estado_id, $nota = '' ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'gpi_historial', [
            'pedido_id'  => absint( $pedido_id ),
            'estado_id'  => absint( $estado_id ),
            'nota'       => sanitize_textarea_field( $nota ),
            'usuario_id' => get_current_user_id(),
        ] );
    }

    public static function get_historial( $pedido_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT h.*, e.nombre AS estado_nombre, e.color AS estado_color, u.display_name AS usuario
             FROM {$wpdb->prefix}gpi_historial h
             LEFT JOIN {$wpdb->prefix}gpi_estados e ON h.estado_id = e.id
             LEFT JOIN {$wpdb->users} u ON h.usuario_id = u.ID
             WHERE h.pedido_id = %d
             ORDER BY h.fecha ASC", $pedido_id
        ) );
    }

    // ── ESTADOS ───────────────────────────────────────────────────────────

    public static function get_estados( $solo_activos = true ) {
        global $wpdb;
        $where = $solo_activos ? 'WHERE activo = 1' : '';
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}gpi_estados $where ORDER BY orden ASC" );
    }

    public static function get_estado( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}gpi_estados WHERE id = %d", $id
        ) );
    }

    public static function get_estados_ocultos_ids() {
        global $wpdb;
        $ids = $wpdb->get_col(
            "SELECT id FROM {$wpdb->prefix}gpi_estados WHERE ocultar_por_defecto = 1"
        );
        return array_map( 'intval', $ids );
    }

    public static function insert_estado_item( $data ) {
        global $wpdb;
        $nombre = sanitize_text_field( $data['nombre'] );
        $slug   = sanitize_title( $nombre );

        // Ensure unique slug
        $base = $slug;
        $i    = 1;
        while ( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_estados WHERE slug = %s", $slug ) ) > 0 ) {
            $slug = $base . '-' . $i++;
        }

        $max_orden = (int) $wpdb->get_var( "SELECT MAX(orden) FROM {$wpdb->prefix}gpi_estados" );

        return $wpdb->insert( $wpdb->prefix . 'gpi_estados', [
            'nombre'              => $nombre,
            'slug'                => $slug,
            'color'               => sanitize_hex_color( $data['color'] ?? '#cccccc' ) ?: '#cccccc',
            'orden'               => $max_orden + 1,
            'activo'              => isset( $data['activo'] ) ? (int) (bool) $data['activo'] : 1,
            'ocultar_por_defecto' => isset( $data['ocultar_por_defecto'] ) ? (int) (bool) $data['ocultar_por_defecto'] : 0,
        ] );
    }

    public static function update_estado_item( $id, $data ) {
        global $wpdb;
        $update = [];
        if ( isset( $data['nombre'] ) ) {
            $update['nombre'] = sanitize_text_field( $data['nombre'] );
        }
        if ( isset( $data['color'] ) ) {
            $update['color'] = sanitize_hex_color( $data['color'] ) ?: '#cccccc';
        }
        if ( isset( $data['activo'] ) ) {
            $update['activo'] = (int) (bool) $data['activo'];
        }
        if ( isset( $data['ocultar_por_defecto'] ) ) {
            $update['ocultar_por_defecto'] = (int) (bool) $data['ocultar_por_defecto'];
        }
        if ( empty( $update ) ) return false;
        return $wpdb->update( $wpdb->prefix . 'gpi_estados', $update, [ 'id' => absint( $id ) ] ) !== false;
    }

    public static function delete_estado_item( $id ) {
        global $wpdb;
        $id    = absint( $id );
        $count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_pedidos WHERE estado_id = %d", $id
        ) );
        if ( $count > 0 ) {
            return new WP_Error( 'en_uso', "No se puede eliminar: {$count} pedido(s) usan este estado." );
        }
        $wpdb->delete( $wpdb->prefix . 'gpi_historial', [ 'estado_id' => $id ] );
        return $wpdb->delete( $wpdb->prefix . 'gpi_estados', [ 'id' => $id ] ) !== false;
    }

    public static function mover_estado( $id, $direction ) {
        global $wpdb;
        $id        = absint( $id );
        $table     = $wpdb->prefix . 'gpi_estados';
        $current   = $wpdb->get_row( $wpdb->prepare( "SELECT id, orden FROM $table WHERE id = %d", $id ) );
        if ( ! $current ) return false;

        if ( $direction === 'up' ) {
            $swap = $wpdb->get_row( $wpdb->prepare(
                "SELECT id, orden FROM $table WHERE orden < %d ORDER BY orden DESC LIMIT 1",
                $current->orden
            ) );
        } else {
            $swap = $wpdb->get_row( $wpdb->prepare(
                "SELECT id, orden FROM $table WHERE orden > %d ORDER BY orden ASC LIMIT 1",
                $current->orden
            ) );
        }

        if ( ! $swap ) return false;

        // Use transaction to ensure both updates happen atomically
        $wpdb->query( 'START TRANSACTION' );
        $result1 = $wpdb->update( $table, [ 'orden' => $swap->orden ],    [ 'id' => $current->id ] );
        $result2 = $wpdb->update( $table, [ 'orden' => $current->orden ], [ 'id' => $swap->id ] );
        
        if ( $result1 !== false && $result2 !== false ) {
            $wpdb->query( 'COMMIT' );
            return true;
        } else {
            $wpdb->query( 'ROLLBACK' );
            return false;
        }
    }

    // ── ETIQUETAS ─────────────────────────────────────────────────────────

    public static function get_etiquetas( $solo_activos = true ) {
        global $wpdb;
        $where = $solo_activos ? 'WHERE activo = 1' : '';
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}gpi_etiquetas $where ORDER BY nombre ASC" );
    }

    public static function get_etiqueta( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}gpi_etiquetas WHERE id = %d", $id
        ) );
    }

    public static function insert_etiqueta( $data ) {
        global $wpdb;
        return $wpdb->insert( $wpdb->prefix . 'gpi_etiquetas', [
            'nombre' => sanitize_text_field( $data['nombre'] ),
            'color'  => sanitize_hex_color( $data['color'] ?? '#6b7280' ) ?: '#6b7280',
            'activo' => isset( $data['activo'] ) ? (int) (bool) $data['activo'] : 1,
        ] );
    }

    public static function update_etiqueta( $id, $data ) {
        global $wpdb;
        $update = [];
        if ( isset( $data['nombre'] ) ) {
            $update['nombre'] = sanitize_text_field( $data['nombre'] );
        }
        if ( isset( $data['color'] ) ) {
            $update['color'] = sanitize_hex_color( $data['color'] ) ?: '#6b7280';
        }
        if ( isset( $data['activo'] ) ) {
            $update['activo'] = (int) (bool) $data['activo'];
        }
        if ( empty( $update ) ) return false;
        return $wpdb->update( $wpdb->prefix . 'gpi_etiquetas', $update, [ 'id' => absint( $id ) ] ) !== false;
    }

    public static function delete_etiqueta( $id ) {
        global $wpdb;
        $id    = absint( $id );
        $count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_pedidos WHERE etiqueta_id = %d", $id
        ) );
        if ( $count > 0 ) {
            return new WP_Error( 'en_uso', "No se puede eliminar: {$count} pedido(s) usan esta etiqueta." );
        }
        return $wpdb->delete( $wpdb->prefix . 'gpi_etiquetas', [ 'id' => $id ] ) !== false;
    }

    // ── STOCK Y TIQUES DEL TPV ───────────────────────────────────────────

    /** Guarda o actualiza el stock de varios artículos (por SKU) de una tacada. */
    public static function upsert_stock( $items ) {
        global $wpdb;
        $tabla = $wpdb->prefix . 'gpi_stock';
        foreach ( $items as $item ) {
            $sku = sanitize_text_field( $item['sku'] ?? '' );
            if ( '' === $sku ) {
                continue;
            }
            $wpdb->query( $wpdb->prepare(
                "INSERT INTO $tabla (sku, nombre, stock, precio) VALUES (%s, %s, %f, %f)
                 ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), stock = VALUES(stock), precio = VALUES(precio)",
                $sku,
                sanitize_text_field( $item['nombre'] ?? '' ),
                floatval( $item['stock'] ?? 0 ),
                floatval( $item['precio'] ?? 0 )
            ) );
        }
    }

    public static function get_stock( $search = '', $per_page = 50, $paged = 1 ) {
        global $wpdb;
        $where  = '1=1';
        $values = [];
        if ( '' !== $search ) {
            $where   .= ' AND (sku LIKE %s OR nombre LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $values[] = $like;
            $values[] = $like;
        }
        $values[] = max( 1, (int) $per_page );
        $values[] = ( max( 1, (int) $paged ) - 1 ) * max( 1, (int) $per_page );
        $sql = "SELECT * FROM {$wpdb->prefix}gpi_stock WHERE $where ORDER BY nombre ASC LIMIT %d OFFSET %d";
        return $wpdb->get_results( $wpdb->prepare( $sql, ...$values ) );
    }

    public static function count_stock( $search = '' ) {
        global $wpdb;
        if ( '' === $search ) {
            return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_stock" );
        }
        $like = '%' . $wpdb->esc_like( $search ) . '%';
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_stock WHERE sku LIKE %s OR nombre LIKE %s", $like, $like
        ) );
    }

    /** Guarda un tique del TPV. Repetirlo (mismo tpv_id) solo lo actualiza: no duplica. */
    public static function upsert_venta( $v ) {
        global $wpdb;
        $tabla = $wpdb->prefix . 'gpi_ventas';
        return $wpdb->query( $wpdb->prepare(
            "INSERT INTO $tabla (tpv_id, numero, creado_en, total, es_devolucion, metodos, lineas) VALUES (%s, %d, %s, %f, %d, %s, %s)
             ON DUPLICATE KEY UPDATE numero = VALUES(numero), creado_en = VALUES(creado_en), total = VALUES(total),
                 es_devolucion = VALUES(es_devolucion), metodos = VALUES(metodos), lineas = VALUES(lineas)",
            sanitize_text_field( $v['id'] ?? '' ),
            absint( $v['numero'] ?? 0 ),
            sanitize_text_field( $v['creado_en'] ?? current_time( 'mysql' ) ),
            floatval( $v['total'] ?? 0 ),
            ! empty( $v['es_devolucion'] ) ? 1 : 0,
            wp_json_encode( $v['metodos'] ?? [] ),
            wp_json_encode( $v['lineas'] ?? [] )
        ) ) !== false;
    }

    public static function get_ventas( $args = [] ) {
        global $wpdb;
        $defaults = [ 'desde' => '', 'hasta' => '', 'per_page' => 50, 'paged' => 1 ];
        $args     = wp_parse_args( $args, $defaults );
        $where    = '1=1';
        $values   = [];
        if ( '' !== $args['desde'] ) {
            $where   .= ' AND creado_en >= %s';
            $values[] = $args['desde'] . ' 00:00:00';
        }
        if ( '' !== $args['hasta'] ) {
            $where   .= ' AND creado_en <= %s';
            $values[] = $args['hasta'] . ' 23:59:59';
        }
        $values[] = max( 1, (int) $args['per_page'] );
        $values[] = ( max( 1, (int) $args['paged'] ) - 1 ) * max( 1, (int) $args['per_page'] );
        $sql = "SELECT * FROM {$wpdb->prefix}gpi_ventas WHERE $where ORDER BY creado_en DESC LIMIT %d OFFSET %d";
        return $wpdb->get_results( $wpdb->prepare( $sql, ...$values ) );
    }

    public static function count_ventas( $desde = '', $hasta = '' ) {
        global $wpdb;
        $where  = '1=1';
        $values = [];
        if ( '' !== $desde ) {
            $where   .= ' AND creado_en >= %s';
            $values[] = $desde . ' 00:00:00';
        }
        if ( '' !== $hasta ) {
            $where   .= ' AND creado_en <= %s';
            $values[] = $hasta . ' 23:59:59';
        }
        $sql = "SELECT COUNT(*) FROM {$wpdb->prefix}gpi_ventas WHERE $where";
        return (int) ( $values ? $wpdb->get_var( $wpdb->prepare( $sql, ...$values ) ) : $wpdb->get_var( $sql ) );
    }

    public static function get_venta( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}gpi_ventas WHERE id = %d", $id ) );
    }

    /** Totales, por día, por forma de pago y más vendidos, igual que el informe del teléfono. */
    public static function get_informes( $desde, $hasta ) {
        global $wpdb;
        $filas = $wpdb->get_results( $wpdb->prepare(
            "SELECT total, es_devolucion, metodos, lineas, DATE(creado_en) AS dia
             FROM {$wpdb->prefix}gpi_ventas WHERE creado_en >= %s AND creado_en <= %s ORDER BY creado_en ASC",
            $desde . ' 00:00:00', $hasta . ' 23:59:59'
        ) );

        $total        = 0.0;
        $tickets      = 0;
        $devoluciones = 0;
        $por_metodo   = [];
        $por_dia      = [];
        $productos    = [];

        foreach ( $filas as $f ) {
            $total += (float) $f->total;
            if ( $f->es_devolucion ) {
                $devoluciones++;
            } else {
                $tickets++;
            }
            foreach ( (array) json_decode( $f->metodos, true ) as $metodo => $importe ) {
                $por_metodo[ $metodo ] = ( $por_metodo[ $metodo ] ?? 0 ) + (float) $importe;
            }
            if ( ! isset( $por_dia[ $f->dia ] ) ) {
                $por_dia[ $f->dia ] = [ 'total' => 0.0, 'tickets' => 0 ];
            }
            $por_dia[ $f->dia ]['total'] += (float) $f->total;
            $por_dia[ $f->dia ]['tickets']++;
            foreach ( (array) json_decode( $f->lineas, true ) as $linea ) {
                $nombre = $linea['nombre'] ?? '?';
                if ( ! isset( $productos[ $nombre ] ) ) {
                    $productos[ $nombre ] = [ 'cantidad' => 0.0, 'total' => 0.0 ];
                }
                $productos[ $nombre ]['cantidad'] += (float) ( $linea['cantidad'] ?? 0 );
                $productos[ $nombre ]['total']    += (float) ( $linea['total'] ?? 0 );
            }
        }

        uasort( $productos, fn( $a, $b ) => $b['total'] <=> $a['total'] );

        return [
            'tickets'      => $tickets,
            'devoluciones' => $devoluciones,
            'total'        => round( $total, 2 ),
            'por_metodo'   => $por_metodo,
            'por_dia'      => $por_dia,
            'top'          => array_slice( $productos, 0, 10, true ),
        ];
    }
}
