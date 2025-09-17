<?php
/**
 * Generador de contraseña hash para administrador
 * Usar una sola vez para generar la contraseña del admin
 * ELIMINAR ESTE ARCHIVO DESPUÉS DE USAR
 */

// Cambia esta contraseña por la que quieras usar
$nueva_password = "BunuelosAdmin2025!";

// Generar hash
$hash = password_hash($nueva_password, PASSWORD_BCRYPT);

echo "<h1>🔑 Generador de Contraseña - El Rey de los Buñuelos</h1>";
echo "<div style='font-family: Arial; padding: 20px; background: #f0f0f0; margin: 20px; border-radius: 8px;'>";
echo "<h3>Tu nueva contraseña:</h3>";
echo "<p><strong>" . htmlspecialchars($nueva_password) . "</strong></p>";
echo "<h3>Hash para la base de datos:</h3>";
echo "<p style='background: white; padding: 10px; border: 1px solid #ccc; word-break: break-all;'>";
echo "<code>" . $hash . "</code>";
echo "</p>";
echo "<h3>SQL para ejecutar en phpMyAdmin:</h3>";
echo "<p style='background: white; padding: 10px; border: 1px solid #ccc;'>";
echo "<code>UPDATE admin_users SET password_hash='" . $hash . "' WHERE username='admin';</code>";
echo "</p>";
echo "<div style='background: #ffeeee; padding: 10px; border: 1px solid #ff0000; margin-top: 20px;'>";
echo "<strong>⚠️ IMPORTANTE:</strong> Elimina este archivo después de usar: generar_password.php";
echo "</div>";
echo "</div>";

// Instrucciones
echo "<div style='font-family: Arial; padding: 20px; margin: 20px;'>";
echo "<h3>📋 Instrucciones:</h3>";
echo "<ol>";
echo "<li>Copia el SQL de arriba</li>";
echo "<li>Abre phpMyAdmin: <a href='http://localhost/phpmyadmin/' target='_blank'>http://localhost/phpmyadmin/</a></li>";
echo "<li>Selecciona la base de datos: bunuelos_db</li>";
echo "<li>Ve a la pestaña 'SQL'</li>";
echo "<li>Pega el código SQL y ejecuta</li>";
echo "<li><strong>ELIMINA este archivo: generar_password.php</strong></li>";
echo "</ol>";
echo "</div>";
?>