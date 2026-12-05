<?php
// ============================================================
// MODULO: MODELO DE CATEGORIAS (Tabla: categories)
// ============================================================

class Categoria {
    public static function create(array $data) {
        Database::query(
            "INSERT INTO categories (name, description, sort_order) VALUES (?, ?, ?)",
            [$data['nombre'], $data['descripcion'] ?? '', $data['orden'] ?? 0]
        );
        return Database::insertId();
    }

    public static function update(int $id, array $data) {
        Database::query(
            "UPDATE categories SET name=?, description=?, sort_order=? WHERE id=?",
            [$data['nombre'], $data['descripcion'] ?? '', $data['orden'] ?? 0, $id]
        );
    }
}
