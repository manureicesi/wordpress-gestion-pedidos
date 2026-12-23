<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap gpi-wrap">
  <h1 class="wp-heading-inline">Gestión de Pedidos</h1>
  <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-nuevo-pedido' ) ); ?>" class="page-title-action">+ Nuevo Pedido</a>
  <hr class="wp-header-end">

  <!-- Filtros -->
  <div class="gpi-filters">
    <form method="get" class="gpi-filter-form">
      <input type="hidden" name="page" value="gpi-pedidos">
      <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Buscar pedido, solicitante…" class="gpi-search-input">

      <select name="estado" class="gpi-select">
        <option value="">— Todos los estados —</option>
        <?php foreach ( $estados as $e ) : ?>
          <option value="<?php echo esc_attr( $e->id ); ?>" <?php selected( $estado_id, $e->id ); ?>>
            <?php echo esc_html( $e->nombre ); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <?php if ( ! empty( $etiquetas ) ) : ?>
      <select name="etiqueta" class="gpi-select">
        <option value="">— Todas las etiquetas —</option>
        <?php foreach ( $etiquetas as $et ) : ?>
          <option value="<?php echo esc_attr( $et->id ); ?>" <?php selected( $etiqueta_id, $et->id ); ?>>
            <?php echo esc_html( $et->nombre ); ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>

      <label class="gpi-check-label">
        <input type="checkbox" name="mostrar_listos" value="1" <?php checked( $mostrar_listos ); ?>>
        Mostrar todos
      </label>

      <button type="submit" class="button">Filtrar</button>
      <?php if ( $search || $estado_id || $etiqueta_id || $mostrar_listos ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-pedidos' ) ); ?>" class="button">✕ Limpiar</a>
      <?php endif; ?>
    </form>

    <div class="gpi-filter-right">
      <span class="gpi-total"><?php echo esc_html( $total ); ?> pedido(s)</span>
      <a href="#" id="gpi-btn-csv" class="button gpi-btn-export">
        Descargar CSV
      </a>
    </div>
  </div>

  <!-- Tabla -->
  <?php if ( empty( $pedidos ) ) : ?>
    <p class="gpi-empty">No se encontraron pedidos.
      <?php if ( ! $mostrar_listos && ! $estado_id ) : ?>
        <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'gpi-pedidos', 'mostrar_listos' => 1 ], admin_url( 'admin.php' ) ) ); ?>">Mostrar pedidos listos</a>
      <?php endif; ?>
    </p>
  <?php else : ?>
  <div class="gpi-table-wrapper">
  <table class="gpi-table">
    <thead>
      <tr>
        <th>Número</th>
        <th>Solicitante</th>
        <th>Contacto</th>
        <th>Descripción</th>
        <th>Etiqueta</th>
        <th>Estado</th>
        <th>Presupuesto</th>
        <th>Fecha</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ( $pedidos as $p ) : ?>
      <tr data-id="<?php echo esc_attr( $p->id ); ?>">
        <td class="gpi-numero">
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-editar-pedido&pedido_id=' . $p->id ) ); ?>">
            <?php echo esc_html( $p->numero ); ?>
          </a>
        </td>
        <td><?php echo esc_html( $p->solicitante ); ?></td>
        <td class="gpi-contacto">
          <?php if ( $p->telefono ) : ?><div><?php echo esc_html( $p->telefono ); ?></div><?php endif; ?>
          <?php if ( $p->email ) : ?><div class="small" style="color:#6b7280;"><?php echo esc_html( $p->email ); ?></div><?php endif; ?>
        </td>
        <td class="gpi-desc"><?php echo esc_html( wp_trim_words( $p->descripcion, 12 ) ); ?></td>
        <td>
          <?php if ( $p->etiqueta_nombre ) : ?>
            <?php echo GPI_Estados::badge( $p->etiqueta_nombre, $p->etiqueta_color ); ?>
          <?php else : ?>
            <span style="color:#d1d5db">—</span>
          <?php endif; ?>
        </td>
        <td>
          <div class="gpi-estado-cell">
            <span class="gpi-badge gpi-badge-<?php echo esc_attr( $p->id ); ?>"
                  style="background:<?php echo esc_attr( $p->estado_color ); ?>">
              <?php echo esc_html( $p->estado_nombre ); ?>
            </span>
            <select class="gpi-estado-select" data-pedido="<?php echo esc_attr( $p->id ); ?>">
              <?php foreach ( $estados as $e ) : ?>
                <option value="<?php echo esc_attr( $e->id ); ?>" <?php selected( $p->estado_id, $e->id ); ?>>
                  <?php echo esc_html( $e->nombre ); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </td>
        <td>
          <?php if ( $p->presupuesto > 0 ) : ?>
            <?php echo esc_html( number_format( $p->presupuesto, 2, ',', '.' ) . ' €' ); ?>
            <?php if ( $p->pagado ) : ?>
              <span class="gpi-pagado-badge" title="Pagado">✅</span>
            <?php endif; ?>
          <?php else : ?>
            —
          <?php endif; ?>
        </td>
        <td><?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $p->creado_en ) ) ); ?></td>
        <td class="gpi-actions">
          <button class="button button-small gpi-btn-pagado <?php echo $p->pagado ? 'pagado' : ''; ?>" data-id="<?php echo esc_attr( $p->id ); ?>" data-presupuesto="<?php echo esc_attr( $p->presupuesto ); ?>" data-tooltip="<?php echo $p->pagado ? 'Marcar como no pagado' : 'Marcar como pagado'; ?>">
            <?php echo $p->pagado ? '💰' : '🪙'; ?>
          </button>
          <?php if ( $wa = GPI_Pedido::whatsapp_url( $p ) ) : ?>
            <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" class="button button-small" data-tooltip="Enviar WhatsApp">💬</a>
          <?php endif; ?>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-editar-pedido&pedido_id=' . $p->id ) ); ?>" class="button button-small" data-tooltip="Editar pedido">✏️</a>
          <button class="button button-small gpi-btn-print" data-id="<?php echo esc_attr( $p->id ); ?>" data-tooltip="Imprimir resguardo">🖨️</button>
          <button class="button button-small gpi-btn-delete" data-id="<?php echo esc_attr( $p->id ); ?>" data-tooltip="Eliminar pedido">🗑️</button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>

  <!-- Paginación -->
  <?php if ( $pages > 1 ) : ?>
  <div class="gpi-pagination">
    <?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
      <?php
        $url = add_query_arg( [
            'page'          => 'gpi-pedidos',
            'paged'         => $i,
            's'             => $search,
            'estado'        => $estado_id,
            'etiqueta'      => $etiqueta_id,
            'mostrar_listos'=> $mostrar_listos ? 1 : '',
        ], admin_url( 'admin.php' ) );
      ?>
      <a href="<?php echo esc_url( $url ); ?>" class="<?php echo $i === $paged ? 'current' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
