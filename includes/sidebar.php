<?php
// Prevenir acceso directo
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    die('Acceso directo no permitido');
}
?>

<!-- Sidebar -->
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="participantes.php">
                    <i class="bi bi-people"></i>
                    Participantes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="san.php">
                    <i class="bi bi-wallet2"></i>
                    San
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="pagos.php">
                    <i class="bi bi-cash-coin"></i>
                    Pagos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="reportes.php">
                    <i class="bi bi-graph-up"></i>
                    Reportes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="cambiar-password.php">
                    <i class="bi bi-shield-lock"></i>
                    Cambiar Contraseña
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="configurar-seguridad.php">
                    <i class="bi bi-question-circle"></i>
                    Seguridad
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</nav>