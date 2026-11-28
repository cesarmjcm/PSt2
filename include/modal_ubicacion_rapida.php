<div class="modal modal-ubicacion-rapida" id="modalUbicacionRapida" style="display:none;">
    <div class="modal-content-wrapper modal-content-wrapper--ubicacion">
        <section class="formulario-planificacion">
            <div class="modal-ubicacion-rapida__header">
                <h2 class="section-title">Añadir ubicación</h2>
                <button type="button" class="close-button-ubicacion" aria-label="Cerrar">&times;</button>
            </div>
            <form id="form-ubicacion-rapida" novalidate>
                <div id="ubicacion-rapida-aviso" class="form-aviso" role="status" aria-live="polite" hidden></div>
                <fieldset class="ubicacion-rapida-tipo">
                    <legend>¿Qué tipo de ubicación vas a añadir?</legend>
                    <?php if (esAdministrador()): ?>
                        <label><input type="radio" name="tipo_nueva_ubicacion" value="biblioteca"> Biblioteca</label>
                    <?php endif; ?>
                    <label><input type="radio" name="tipo_nueva_ubicacion" value="espacio" checked> Espacio cultural</label>
                </fieldset>
                <div class="ubicacion-rapida-grid">
                    <div>
                        <label for="ubicacion-rapida-parroquia">Parroquia</label>
                        <select id="ubicacion-rapida-parroquia" name="id_parroquia" required>
                            <option value="">Seleccione una parroquia</option>
                            <?php foreach ($parroquias as $parroquia): ?>
                                <option value="<?= htmlspecialchars($parroquia['id'], ENT_QUOTES, 'UTF-8') ?>" data-municipio="<?= htmlspecialchars($parroquia['id_municipio'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($parroquia['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ubicacion-rapida-nombre">Nombre</label>
                        <input type="text" id="ubicacion-rapida-nombre" name="nombre" maxlength="50" required>
                    </div>
                    <div class="ubicacion-rapida-espacio">
                        <label for="ubicacion-rapida-capacidad">Capacidad</label>
                        <input type="number" id="ubicacion-rapida-capacidad" name="capacidad" min="0" max="100000" value="0">
                    </div>
                    <div class="ubicacion-rapida-biblioteca hidden">
                        <label for="ubicacion-rapida-correo">Correo (opcional)</label>
                        <input type="email" id="ubicacion-rapida-correo" name="correo" maxlength="30">
                    </div>
                    <div class="ubicacion-rapida-biblioteca hidden">
                        <label for="ubicacion-rapida-redes">Redes sociales (opcional)</label>
                        <input type="text" id="ubicacion-rapida-redes" name="redes_sociales" maxlength="40">
                    </div>
                    <div>
                        <label for="ubicacion-rapida-direccion">Dirección (opcional)</label>
                        <input type="text" id="ubicacion-rapida-direccion" name="direccion" maxlength="30">
                    </div>
                    <div class="ubicacion-rapida-espacio">
                        <label for="ubicacion-rapida-contacto">Método de contacto (opcional)</label>
                        <input type="text" id="ubicacion-rapida-contacto" name="metodo_contactar" maxlength="100">
                    </div>
                </div>
                <div class="ubicacion-rapida-acciones">
                    <button type="button" class="btn-secondary close-button-ubicacion">Cancelar</button>
                    <button type="submit" class="btn-primary" id="btnGuardarUbicacionRapida">Guardar ubicación</button>
                </div>
            </form>
        </section>
    </div>
</div>
