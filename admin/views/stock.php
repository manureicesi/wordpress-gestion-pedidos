<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap gpi-wrap">
  <h1 class="wp-heading-inline">Stock de la tienda</h1>
  <hr class="wp-header-end">

  <p class="description">Lo sube el TPV solo, cuando tiene activada la opción «Subir también el stock y los
    tiques al plugin de Pedidos Internos» (Administración → WooCommerce).</p>

  <div class="gpi-filters">
    <form method="get" class="gpi-filter-form">
      <input type="hidden" name="page" value="gpi-stock">
      <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Buscar por nombre o referencia…" class="gpi-search-input">
      <button type="submit" class="button">Filtrar</button>
      <?php if ( $search ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-stock' ) ); ?>" class="button">✕ Limpiar</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="gpi-card">
    <?php if ( empty( $stock ) ) : ?>
      <p>No hay stock todavía.</p>
    <?php else : ?>
    <table class="widefat fixed striped">
      <thead>
        <tr>
          <th>Referencia</th>
          <th>Nombre</th>
          <th>Stock</th>
          <th>Precio</th>
          <th>Actualizado</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $stock as $a ) : ?>
        <tr>
          <td><?php echo esc_html( $a->sku ); ?></td>
          <td><?php echo esc_html( $a->nombre ); ?></td>
          <td><?php echo esc_html( rtrim( rtrim( number_format( (float) $a->stock, 3, ',', '.' ), '0' ), ',' ) ); ?></td>
          <td><?php echo esc_html( number_format( (float) $a->precio, 2, ',', '.' ) ); ?> €</td>
          <td><?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $a->actualizado_en ) ) ); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <?php if ( $pages > 1 ) : ?>
  <div class="gpi-pagination">
    <?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
      <?php $url = add_query_arg( [ 'page' => 'gpi-stock', 'paged' => $i, 's' => $search ], admin_url( 'admin.php' ) ); ?>
      <a href="<?php echo esc_url( $url ); ?>" class="<?php echo $i === $paged ? 'current' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
