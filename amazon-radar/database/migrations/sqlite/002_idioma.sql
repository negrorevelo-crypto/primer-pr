-- Idioma de la interfaz que eligió cada cuenta (es-CO, en-US, …). Vacío = idioma por defecto.
ALTER TABLE users ADD COLUMN locale VARCHAR(10) NULL;
