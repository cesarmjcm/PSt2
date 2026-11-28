ALTER TABLE `actividad`
  ADD COLUMN `id_artista` int(10) DEFAULT NULL AFTER `id_nivel_impacto`,
  ADD KEY `actividad_ibfk_artista` (`id_artista`),
  ADD CONSTRAINT `actividad_ibfk_artista`
    FOREIGN KEY (`id_artista`) REFERENCES `artista` (`id`) ON DELETE SET NULL;
