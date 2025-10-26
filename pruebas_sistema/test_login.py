import time
import logging
import sys
import io
from datetime import datetime
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# 🔧 Forzar UTF-8 en la consola de Windows
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')

# 📌 Configuración de logs
log_filename = f"test_login_logout_{datetime.now().strftime('%Y%m%d_%H%M%S')}.log"
logging.basicConfig(
    filename=log_filename,
    level=logging.INFO,
    format="[%(asctime)s] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
    encoding='utf-8'
)

def log(msg):
    print(f"[{datetime.now().strftime('%Y-%m-%d %H:%M:%S')}] {msg}")
    logging.info(msg)

# 📧 Credenciales de prueba
test_credentials = [
    ("Yusi", "lacalvaseacerca12"),
    ("jmeter_cli_2@test.com", "jmeterpass"),
    ("jmeter_cli_3@test.com", "jmeterpass"),
    ("jmeter_cli_4@test.com", "jmeterpass"),
    ("jmeter_cli_5@test.com", "jmeterpass"),
    ("jmeter_emp_6@test.com", "jmeterpass"),
    ("jmeter_emp_7@test.com", "jmeterpass"),
    ("jmeter_emp_8@test.com", "jmeterpass"),
    ("jmeter_emp_9@test.com", "jmeterpass"),
    ("jmeter_emp_10@test.com", "jmeterpass"),
]

# Configuración del driver
options = webdriver.ChromeOptions()
options.binary_location = r"C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe"

# Seleccionar credenciales (cambia el índice para probar diferentes usuarios)
username, password = test_credentials[0]  # Usa el primer usuario

driver = webdriver.Chrome(options=options)
driver.maximize_window()

try:
    start_time = time.time()
    
    # 1. Cargar página principal
    log("🌐 Cargando página principal...")
    driver.get("http://localhost/handhelhearts/index.php")
    log("✅ Página principal cargada correctamente.")
    time.sleep(2)

    # 2. Hacer clic en el botón "Identifícate/Regístrate" del header
    log("🔍 Buscando botón de login en el header...")
    login_link = WebDriverWait(driver, 10).until(
        EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=user&action=login')]"))
    )
    login_link.click()
    log("✅ Click en 'Identifícate/Regístrate' realizado.")
    time.sleep(2)

    # 3. Esperar a que cargue la página de login (buscar el campo "username", NO "email")
    log("⏳ Esperando que cargue el formulario de login...")
    WebDriverWait(driver, 10).until(
        EC.presence_of_element_located((By.NAME, "username"))  # ✅ CORREGIDO: era "email"
    )
    log("✅ Página de login cargada.")

    # 4. Rellenar el formulario de login
    log(f"📝 Rellenando credenciales: {username}")
    username_input = driver.find_element(By.NAME, "username")  # ✅ CORREGIDO
    username_input.clear()
    username_input.send_keys(username)

    password_input = driver.find_element(By.NAME, "password")
    password_input.clear()
    password_input.send_keys(password)
    log("✅ Credenciales ingresadas.")

    # 5. Enviar formulario
    submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
    submit_btn.click()
    log("📤 Formulario de login enviado.")
    time.sleep(3)

    # 6. Validar login exitoso (buscar el dropdown de usuario en el header)
    try:
        user_dropdown = WebDriverWait(driver, 10).until(
            EC.presence_of_element_located((By.CLASS_NAME, "user-dropdown"))
        )
        log("🎉 Login exitoso: dropdown de usuario detectado.")
    except:
        log("❌ Error: No se detectó el login exitoso.")
        raise Exception("Login fallido")

    # 7. Esperar un momento antes de cerrar sesión
    time.sleep(2)

    # 8. Abrir el dropdown del usuario
    log("🖱️ Abriendo menú de usuario...")
    dropdown_toggle = driver.find_element(By.CLASS_NAME, "user-dropdown-toggle")
    dropdown_toggle.click()
    time.sleep(1)

    # 9. Hacer clic en "Cerrar sesión"
    log("🚪 Cerrando sesión...")
    logout_link = WebDriverWait(driver, 10).until(
        EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=user&action=logout')]"))
    )
    logout_link.click()
    log("✅ Click en 'Cerrar sesión' realizado.")
    time.sleep(3)

    # 10. Validar que se cerró sesión (debe aparecer nuevamente "Identifícate/Regístrate")
    try:
        WebDriverWait(driver, 10).until(
            EC.presence_of_element_located((By.XPATH, "//span[contains(text(), 'Identifícate/Regístrate')]"))
        )
        log("🎉 Cierre de sesión exitoso.")
    except:
        log("⚠️ No se pudo verificar el cierre de sesión.")

    total = time.time() - start_time
    log(f"⏱️ Prueba completada en {total:.2f} segundos.")

except Exception as e:
    log(f"❌ Error en la prueba: {e}")
    # Tomar screenshot en caso de error
    try:
        screenshot_name = f"error_screenshot_{datetime.now().strftime('%Y%m%d_%H%M%S')}.png"
        driver.save_screenshot(screenshot_name)
        log(f"📸 Screenshot guardado: {screenshot_name}")
    except:
        pass

finally:
    driver.quit()
    log("🚪 Navegador cerrado.")
    log(f"📄 Log guardado en: {log_filename}")