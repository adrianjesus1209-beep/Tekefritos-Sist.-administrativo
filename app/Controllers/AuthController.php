<?php
// ============================================================
// MODULO: LOGIN Y CIERRE DE SESION (Autenticacion)
// ============================================================

class AuthController {
    public static function login() {
        $error = "";
        $correo = "";

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $correo = trim($_POST['correo'] ?? '');
            $clave = $_POST['clave'] ?? '';
            $verificar_clave = $_POST['verificar_clave'] ?? '';

            if (empty($correo) || empty($clave) || empty($verificar_clave)) {
                $error = "Por favor, rellena todos los campos. Debe verificar la contraseña.";
            } elseif ($clave !== $verificar_clave) {
                $error = "Las contraseñas no coinciden. Debe verificar la contraseña ingresando la misma.";
            } else {
                try {
                    $result = Database::query(
                        "SELECT id, name, password, role, status FROM users WHERE email = ?",
                        [$correo]
                    );
                    $usuario = Database::fetch($result);

                    if ($usuario && password_verify($clave, $usuario['password'])) {
                        if ($usuario['role'] === 'cliente') {
                            $error = "Tu cuenta no tiene acceso al sistema.";
                        } elseif (($usuario['status'] ?? 'Activo') !== 'Activo') {
                            $error = "Tu cuenta de usuario se encuentra inactiva. Contacta al administrador.";
                        } else {
                            session_regenerate_id(true);
                            Session::set('usuario_id', $usuario['id']);
                            Session::set('nombre', $usuario['name']);
                            Session::set('rol', $usuario['role']);
                            Session::set('correo', $correo);
                            header("Location: index.php?action=admin");
                            exit();
                        }
                    } else {
                        $error = "El correo o la contraseña son incorrectos.";
                    }
                } catch (Exception $e) {
                    $error = "Error del sistema. Intenta más tarde.";
                }
            }
        }

        require_once __DIR__ . '/../../public/views/auth/login.php';
    }

    public static function logout() {
        Session::destroy();
        header("Location: index.php?action=login");
        exit();
    }
}