<?php
// ============================================================
// MODULO: MODELO DE DOCUMENTOS (Tabla: documents)
// ============================================================

class Documento {
    public static function getById(int $id) {
        $res = Database::query("SELECT * FROM documents WHERE id = ?", [$id]);
        return Database::fetch($res);
    }

    public static function create(array $data) {
        Database::query(
            "INSERT INTO documents (contact_id, file_name, stored_file, type, user_id, status)
            VALUES (?, ?, ?, ?, ?, 'Activo')",
            [
                $data['id_contacto'] ?? null,
                $data['nombre_archivo'],
                $data['archivo_real'],
                $data['tipo'] ?? 'Otro',
                $data['id_usuario'] ?? null
            ]
        );
        return Database::insertId();
    }

    public static function delete(int $id) {
        Database::query("UPDATE documents SET status = 'Inactivo' WHERE id = ?", [$id]);
    }
}
