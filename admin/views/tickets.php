<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap gpi-wrap">
  <h1 class="wp-heading-inline">Tickets del TPV</h1>
  <hr class="wp-header-end">

  <div class="gpi-filters">
    <form method="get" class="gpi-filter-form">
      <input type="hidden" name="page" value="gpi-tickets">
      <label>Desde <input type="date" name="desde" value="<?php echo esc_attr( $desde ); ?>"></label>
      <label>Hasta <input type="date" name="hasta" value="<?php echo esc_attr( $hasta ); ?>"></label>
      <button type="submit" class="button">Filtrar</button>
      <?php if ( $desde || $hasta ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-tickets' ) ); ?>" class="button">✕ Limpiar</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="gpi-card">
    <?php if ( empty( $ventas ) ) : ?>
      <p>No hay tickets todavía.</p>
    <?php else : ?>
    <table class="widefat fixed striped">
      <thead>
        <tr>
          <th>Número</th>
          <th>Fecha</th>
          <th>Total</th>
          <th>Tipo</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $ventas as $v ) : ?>
        <tr>
          <td><?php echo esc_html( $v->numero ); ?></td>
          <td><?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $v->creado_en ) ) ); ?></td>
          <td><?php echo esc_html( number_format( (float) $v->total, 2, ',', '.' ) ); ?> €</td>
          <td><?php echo $v->es_devolucion ? '↩️ Devolución' : 'Venta'; ?></td>
          <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-ticket&id=' . $v->id ) ); ?>" class="button button-small">Ver</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <?php if ( $pages > 1 ) : ?>
  <div class="gpi-pagination">
    <?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
      <?php $url = add_query_arg( [ 'page' => 'gpi-tickets', 'paged' => $i, 'desde' => $desde, 'hasta' => $hasta ], admin_url( 'admin.php' ) ); ?>
      <a href="<?php echo esc_url( $url ); ?>" class="<?php echo $i === $paged ? 'current' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
