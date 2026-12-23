<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$max_dia = 0;
foreach ( $informe['por_dia'] as $d ) {
    $max_dia = max( $max_dia, $d['total'] );
}
?>
<div class="wrap gpi-wrap">
  <h1 class="wp-heading-inline">Informes de ventas</h1>
  <hr class="wp-header-end">

  <div class="gpi-filters">
    <form method="get" class="gpi-filter-form">
      <input type="hidden" name="page" value="gpi-informes">
      <label>Desde <input type="date" name="desde" value="<?php echo esc_attr( $desde ); ?>"></label>
      <label>Hasta <input type="date" name="hasta" value="<?php echo esc_attr( $hasta ); ?>"></label>
      <button type="submit" class="button">Ver</button>
    </form>
  </div>

  <?php if ( 0 === $informe['tickets'] && 0 === $informe['devoluciones'] ) : ?>
    <div class="gpi-card"><p>No hay tickets en ese periodo.</p></div>
  <?php else : ?>

  <div class="gpi-card">
    <p style="font-size:28px;font-weight:600;margin:0 0 8px"><?php echo esc_html( number_format( $informe['total'], 2, ',', '.' ) ); ?> €</p>
    <p>
      <?php echo esc_html( $informe['tickets'] ); ?> ticket<?php echo 1 === $informe['tickets'] ? '' : 's'; ?>
      <?php if ( $informe['devoluciones'] > 0 ) : ?>
        · <?php echo esc_html( $informe['devoluciones'] ); ?> devolución<?php echo 1 === $informe['devoluciones'] ? '' : 'es'; ?>
      <?php endif; ?>
      <?php if ( $informe['tickets'] > 0 ) : ?>
        · ticket medio <?php echo esc_html( number_format( $informe['total'] / $informe['tickets'], 2, ',', '.' ) ); ?> €
      <?php endif; ?>
    </p>
    <?php foreach ( $informe['por_metodo'] as $metodo => $importe ) : ?>
      <div class="gpi-metodo-row">
        <span><?php echo esc_html( ucfirst( $metodo ) ); ?></span>
        <span><?php echo esc_html( number_format( $importe, 2, ',', '.' ) ); ?> €</span>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ( ! empty( $informe['por_dia'] ) ) : ?>
  <div class="gpi-card">
    <h2>Por día</h2>
    <?php foreach ( $informe['por_dia'] as $dia => $d ) : ?>
      <div class="gpi-dia-row">
        <span class="gpi-dia-fecha"><?php echo esc_html( date_i18n( 'd/m', strtotime( $dia ) ) ); ?></span>
        <div class="gpi-dia-barra"><div style="width:<?php echo esc_attr( $max_dia > 0 ? round( $d['total'] / $max_dia * 100 ) : 0 ); ?>%"></div></div>
        <span class="gpi-dia-total"><?php echo esc_html( number_format( $d['total'], 2, ',', '.' ) ); ?> €</span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ( ! empty( $informe['top'] ) ) : ?>
  <div class="gpi-card">
    <h2>Más vendidos</h2>
    <table class="widefat fixed striped">
      <thead><tr><th>Artículo</th><th>Cantidad</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ( $informe['top'] as $nombre => $p ) : ?>
        <tr>
          <td><?php echo esc_html( $nombre ); ?></td>
          <td><?php echo esc_html( rtrim( rtrim( number_format( $p['cantidad'], 3, ',', '.' ), '0' ), ',' ) ); ?></td>
          <td><?php echo esc_html( number_format( $p['total'], 2, ',', '.' ) ); ?> €</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <?php endif; ?>
</div>
