<?php
require_once 'database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    // Iniciar sesión
    public function login($username, $password) {
        // Validar inputs
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Usuario y contraseña son requeridos'];
        }
        
        // Prevenir brute force
        $this->checkLoginAttempts($username);
        
        // Buscar usuario
        $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE username = ? AND activo = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Actualizar último login
            $this->updateLastLogin($user['id']);
            
            // Crear sesión
            $this->createSession($user);
            
            // Resetear intentos de login
            $this->resetLoginAttempts($username);
            
            return ['success' => true, 'message' => 'Login exitoso'];
        }
        
        // Registrar intento fallido
        $this->recordFailedAttempt($username);
        
        return ['success' => false, 'message' => 'Usuario o contraseña incorrectos'];
    }
    
    // Crear sesión de usuario
    private function createSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre_completo'] = $user['nombre_completo'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // Regenerar ID de sesión para prevenir fixation
        session_regenerate_id(true);
    }
    
    // Verificar si está logueado
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    // Cerrar sesión
    public static function logout() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    // Prevenir brute force attacks
    private function checkLoginAttempts($username) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as attempts FROM login_attempts 
                                  WHERE username = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $stmt->execute([$username]);
        $result = $stmt->fetch();
        
        if ($result['attempts'] >= 5) {
            die("Demasiados intentos fallidos. Espere 15 minutos antes de intentar nuevamente.");
        }
    }
    
    private function recordFailedAttempt($username) {
        $stmt = $this->db->prepare("INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)");
        $stmt->execute([$username, $_SERVER['REMOTE_ADDR']]);
    }
    
    private function resetLoginAttempts($username) {
        $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE username = ?");
        $stmt->execute([$username]);
    }
    
    private function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    // Generar hash de contraseña
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
    }
    
    // Verificar fuerza de contraseña
    public static function isPasswordStrong($password) {
        return strlen($password) >= 8 && 
               preg_match('/[A-Z]/', $password) && 
               preg_match('/[a-z]/', $password) && 
               preg_match('/[0-9]/', $password);
    }
}

// Crear tabla para intentos de login si no existe
function createLoginAttemptsTable() {
    $db = getDB();
    $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_username_time (username, attempt_time)
    )";
    $db->exec($sql);
}

// Ejecutar al incluir el archivo
createLoginAttemptsTable();
?>