<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap gpi-wrap">
  <h1>Nuevo Pedido</h1>
  <hr class="wp-header-end">

  <div class="gpi-card">
    <div id="gpi-form-msg"></div>
    <form id="gpi-form-nuevo" autocomplete="off">
      <?php wp_nonce_field( 'gpi_nonce', '_wpnonce' ); ?>

      <div class="gpi-form-row">
        <label for="solicitante">Solicitante <span class="required">*</span></label>
        <div class="gpi-ac-wrap">
          <input type="text" id="solicitante" name="solicitante" required maxlength="150" placeholder="Nombre de quien realiza el pedido" autocomplete="off">
          <div id="gpi-solicitante-ac" class="gpi-ac-dropdown"></div>
        </div>
        <input type="hidden" id="wc_customer_id" name="wc_customer_id" value="0">
        <p class="description" id="gpi-cliente-web" style="display:none">🔗 Cliente de la tienda</p>
      </div>

      <div class="gpi-form-row">
        <label for="telefono">Teléfono</label>
        <input type="tel" id="telefono" name="telefono" maxlength="30" placeholder="Ej. 666 123 456">
      </div>

      <div class="gpi-form-row">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="150" placeholder="correo@ejemplo.com">
      </div>

      <div class="gpi-form-row">
        <label for="producto">Producto de la tienda</label>
        <div class="gpi-ac-wrap">
          <input type="text" id="producto" placeholder="Buscar un producto para enlazarlo (opcional)" autocomplete="off">
          <div id="gpi-producto-ac" class="gpi-ac-dropdown"></div>
        </div>
        <input type="hidden" id="wc_product_id" name="wc_product_id" value="0">
        <p class="description" id="gpi-producto-sel" style="display:none"></p>
      </div>

      <div class="gpi-form-row">
        <label for="descripcion">Descripción del pedido <span class="required">*</span></label>
        <textarea id="descripcion" name="descripcion" required rows="5" placeholder="Detalla aquí los artículos o servicios solicitados…"></textarea>
      </div>

      <div class="gpi-form-row">
        <label for="notas">Notas internas</label>
        <textarea id="notas" name="notas" rows="3" placeholder="Notas opcionales (solo visibles internamente)"></textarea>
      </div>

      <div class="gpi-form-row">
        <label for="presupuesto">Presupuesto (€)</label>
        <input type="number" id="presupuesto" name="presupuesto" step="0.01" min="0" placeholder="0.00">
      </div>

      <?php if ( ! empty( $etiquetas ) ) : ?>
      <div class="gpi-form-row">
        <label for="etiqueta_id">Etiqueta</label>
        <select id="etiqueta_id" name="etiqueta_id" class="gpi-select">
          <option value="0">— Sin etiqueta —</option>
          <?php foreach ( $etiquetas as $et ) : ?>
            <option value="<?php echo esc_attr( $et->id ); ?>">
              <?php echo esc_html( $et->nombre ); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

      <div class="gpi-form-row">
        <label>
          <input type="hidden" name="pagado" value="0">
          <input type="checkbox" id="pagado" name="pagado" value="1">
          Pagado
        </label>
      </div>

      <div class="gpi-form-actions">
        <button type="submit" class="button button-primary button-large">Crear Pedido</button>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=gpi-pedidos' ) ); ?>" class="button button-large">Cancelar</a>
      </div>
    </form>
  </div>
</div>
