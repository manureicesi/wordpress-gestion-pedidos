<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$lineas  = (array) json_decode( $venta->lineas, true );
$metodos = (array) json_decode( $venta->metodos, true );
?>
<div class="wrap gpi-wrap">
  <h1>Ticket <?php echo esc_html( $venta->numero ); ?><?php echo $venta->es_devolucion ? ' (devolución)' : ''; ?></h1>
  <hr class="wp-header-end">

  <div class="gpi-card">
    <p><strong>Fecha:</strong> <?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $venta->creado_en ) ) ); ?></p>
    <table class="widefat fixed striped">
      <thead>
        <tr><th>Artículo</th><th>Cantidad</th><th>Precio</th><th>Total</th></tr>
      </thead>
      <tbody>
        <?php foreach ( $lineas as $l ) : ?>
        <tr>
          <td><?php echo esc_html( $l['nombre'] ?? '' ); ?></td>
          <td><?php echo esc_html( rtrim( rtrim( number_format( (float) ( $l['cantidad'] ?? 0 ), 3, ',', '.' ), '0' ), ',' ) ); ?></td>
          <td><?php echo esc_html( number_format( (float) ( $l['precio'] ?? 0 ), 2, ',', '.' ) ); ?> €</td>
          <td><?php echo esc_html( number_format( (float) ( $l['total'] ?? 0 ), 2, ',', '.' ) ); ?> €</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <p style="margin-top:16px"><strong>Formas de pago:</strong>
      <?php foreach ( $metodos as $metodo => $importe ) : ?>
        <?php echo esc_html( ucfirst( $metodo ) ); ?>: <?php echo esc_html( number_format( (float) $importe, 2, ',', '.' ) ); ?> €&nbsp;&nbsp;
      <?php endforeach; ?>
    </p>
    <p><strong>Total: <?php echo esc_html( number_format( (float) $venta->total, 2, ',', '.' ) ); ?> €</strong></p>

    <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-tickets' ) ); ?>" class="button">← Volver</a>
  </div>
</div>
