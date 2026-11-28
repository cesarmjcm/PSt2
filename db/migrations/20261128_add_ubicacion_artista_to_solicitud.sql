ALTER TABLE `solicitud`
  ADD COLUMN `id_espacio_cultural` int(10) DEFAULT NULL AFTER `id_biblioteca`,
  ADD COLUMN `id_artista` int(10) DEFAULT NULL AFTER `id_espacio_cultural`,
  ADD KEY `solicitud_ibfk_espacio` (`id_espacio_cultural`),
  ADD KEY `solicitud_ibfk_artista` (`id_artista`),
  ADD CONSTRAINT `solicitud_ibfk_espacio`
    FOREIGN KEY (`id_espacio_cultural`) REFERENCES `espacio_cultural` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `solicitud_ibfk_artista`
    FOREIGN KEY (`id_artista`) REFERENCES `artista` (`id`) ON DELETE SET NULL;
