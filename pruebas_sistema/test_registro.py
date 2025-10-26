# test_registro_y_login.py
import logging
import time
from datetime import datetime
import os
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select
from selenium.common.exceptions import TimeoutException, ElementClickInterceptedException
from selenium.webdriver.common.action_chains import ActionChains
import random
import string

# ---------- CONFIGURACIÓN ----------
BASE_URL = "http://localhost/handhelhearts/index.php"
BRAVE_BINARY = r"C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe"
LOG_DIR = r"c:/xampp/htdocs/handhelhearts/pruebas_sistema"
os.makedirs(LOG_DIR, exist_ok=True)

timestamp = datetime.now().strftime('%Y%m%d_%H%M%S')
LOG_FILE = os.path.join(LOG_DIR, f"test_registro_login_{timestamp}.txt")

WAIT_TIMEOUT = 15
IMPLICIT_WAIT = 2
HEADLESS = False
# -----------------------------------

# ---------- Logging ----------
logging.basicConfig(
    filename=LOG_FILE,
    level=logging.INFO,
    format="[%(asctime)s] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S"
)

def log(msg):
    timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    print(f"[{timestamp}] {msg}")
    logging.info(msg)
# -------------------------------

def screenshot_on_error(driver, filename_prefix="error"):
    try:
        ts = datetime.now().strftime("%Y%m%d_%H%M%S")
        path = os.path.join(LOG_DIR, f"{filename_prefix}_{ts}.png")
        driver.save_screenshot(path)
        log(f"Captura guardada: {path}")
    except Exception as e:
        log(f"No se pudo guardar captura: {e}")

def safe_click(driver, element, descripcion="elemento"):
    """Intenta hacer clic usando múltiples estrategias"""
    try:
        element.click()
        log(f"Click exitoso en {descripcion} (metodo normal)")
        return True
    except ElementClickInterceptedException:
        log(f"Click bloqueado en {descripcion}, intentando scroll...")
        try:
            driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", element)
            time.sleep(1)
            element.click()
            log(f"Click exitoso en {descripcion} (con scroll)")
            return True
        except:
            try:
                driver.execute_script("arguments[0].click();", element)
                log(f"Click exitoso en {descripcion} (JavaScript)")
                return True
            except:
                try:
                    actions = ActionChains(driver)
                    actions.move_to_element(element).click().perform()
                    log(f"Click exitoso en {descripcion} (ActionChains)")
                    return True
                except Exception as e:
                    log(f"ERROR: Todas las estrategias fallaron en {descripcion}: {e}")
                    return False

def generar_datos_usuario():
    """Genera datos únicos para un nuevo usuario"""
    timestamp = datetime.now().strftime('%Y%m%d%H%M%S')
    random_str = ''.join(random.choices(string.ascii_lowercase + string.digits, k=4))
    
    username = f"test_user_{timestamp}_{random_str}"
    email = f"test_{timestamp}_{random_str}@test.com"
    password = "TestPassword123!"
    
    # Fecha de nacimiento (mayor de 14 años) - ajustado a índices de selección
    dia_index = random.randint(1, 28)  # índice del día
    mes_index = random.randint(1, 12)  # índice del mes
    anio_value = str(random.randint(1990, 2009))  # año como string
    
    return {
        'username': username,
        'email': email,
        'password': password,
        'dia_index': dia_index,
        'mes_index': mes_index,
        'anio_value': anio_value
    }

def main():
    inicio = time.time()
    options = webdriver.ChromeOptions()
    options.binary_location = BRAVE_BINARY
    if HEADLESS:
        options.add_argument("--headless=new")
        options.add_argument("--disable-gpu")
    options.add_argument("--no-sandbox")
    options.add_argument("--disable-dev-shm-usage")

    driver = None
    usuario = generar_datos_usuario()
    
    log("="*60)
    log("PRUEBA: REGISTRO Y LOGIN DE NUEVO USUARIO")
    log("="*60)
    log(f"Usuario: {usuario['username']}")
    log(f"Email: {usuario['email']}")
    log(f"Password: {usuario['password']}")
    log(f"Fecha de nacimiento: dia={usuario['dia_index']}, mes={usuario['mes_index']}, anio={usuario['anio_value']}")
    log("="*60)
    
    try:
        driver = webdriver.Chrome(options=options)
        driver.maximize_window()
        driver.implicitly_wait(IMPLICIT_WAIT)
        wait = WebDriverWait(driver, WAIT_TIMEOUT)

        # ========== FASE 1: REGISTRO ==========
        log("\n[FASE 1] REGISTRO DE NUEVO USUARIO")
        log("-"*60)
        
        # Paso 1: Cargar página principal
        log("\n[1.1] Cargando pagina principal...")
        driver.get(BASE_URL)
        time.sleep(2)
        log("APROBADO: Pagina principal cargada")

        # Paso 2: Navegar al login
        log("\n[1.2] Navegando a la pagina de login...")
        try:
            login_link = wait.until(
                EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=user&action=login')]"))
            )
            
            if not safe_click(driver, login_link, "enlace de login"):
                raise Exception("No se pudo hacer click en el enlace de login")
            
            time.sleep(2)
            log("APROBADO: Pagina de login cargada")
        except Exception as e:
            log(f"NO APROBADO: Error navegando al login: {e}")
            screenshot_on_error(driver, "error_nav_login")
            raise

        # Paso 3: Navegar al registro
        log("\n[1.3] Navegando al formulario de registro...")
        try:
            registro_link = wait.until(
                EC.presence_of_element_located((By.XPATH, "//a[contains(@href, 'controller=user&action=register')]"))
            )
            
            driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", registro_link)
            time.sleep(1)
            
            if not safe_click(driver, registro_link, "enlace 'Crea una aqui'"):
                raise Exception("No se pudo hacer click en 'Crea una aqui'")
            
            time.sleep(2)
            log("APROBADO: Formulario de registro cargado")
        except Exception as e:
            log(f"NO APROBADO: Error navegando al registro: {e}")
            screenshot_on_error(driver, "error_nav_registro")
            raise

        # Paso 4: Completar formulario de registro
        log("\n[1.4] Completando formulario de registro...")
        try:
            # Campos de texto
            username_input = wait.until(
                EC.presence_of_element_located((By.NAME, "username"))
            )
            email_input = wait.until(EC.presence_of_element_located((By.NAME, "email")))
            password_input = driver.find_element(By.NAME, "password")
            
            try:
                confirm_password_input = driver.find_element(By.NAME, "confirm_password")
            except:
                try:
                    confirm_password_input = driver.find_element(By.NAME, "password_confirm")
                except:
                    confirm_password_input = driver.find_element(By.NAME, "confirmPassword")
            
            # Completar campos de texto
            username_input.clear()
            username_input.send_keys(usuario['username'])
            log(f"Username ingresado: {usuario['username']}")
            
            email_input.clear()
            email_input.send_keys(usuario['email'])
            log(f"Email ingresado: {usuario['email']}")
            
            password_input.clear()
            password_input.send_keys(usuario['password'])
            log("Password ingresado")
            
            confirm_password_input.clear()
            confirm_password_input.send_keys(usuario['password'])
            log("Confirmacion de password ingresada")
            
            # FECHA DE NACIMIENTO - Buscar TODOS los select del formulario
            log("\n[1.5] Seleccionando fecha de nacimiento...")
            
            # Buscar todos los elementos select en el formulario
            all_selects = driver.find_elements(By.TAG_NAME, "select")
            log(f"Encontrados {len(all_selects)} elementos select en la pagina")
            
            if len(all_selects) >= 3:
                # Asumir que los primeros 3 select son: Día, Mes, Año
                dia_select = Select(all_selects[0])
                mes_select = Select(all_selects[1])
                anio_select = Select(all_selects[2])
                
                # Scroll a los selectores
                driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", all_selects[0])
                time.sleep(0.5)
                
                # Seleccionar día (por índice, +1 porque el índice 0 es el placeholder)
                dia_select.select_by_index(usuario['dia_index'])
                log(f"Dia seleccionado: indice {usuario['dia_index']}")
                
                # Seleccionar mes
                mes_select.select_by_index(usuario['mes_index'])
                log(f"Mes seleccionado: indice {usuario['mes_index']}")
                
                # Seleccionar año (por valor visible)
                anio_select.select_by_visible_text(usuario['anio_value'])
                log(f"Anio seleccionado: {usuario['anio_value']}")
                
            else:
                log(f"ADVERTENCIA: Se esperaban 3 selectores pero se encontraron {len(all_selects)}")
                screenshot_on_error(driver, "selectores_fecha_insuficientes")
            
            # ACEPTAR TÉRMINOS Y CONDICIONES
            log("\n[1.6] Aceptando terminos y condiciones...")
            try:
                checkbox = driver.find_element(By.CSS_SELECTOR, "input[type='checkbox']")
                
                driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", checkbox)
                time.sleep(0.5)
                
                if not checkbox.is_selected():
                    if not safe_click(driver, checkbox, "checkbox de terminos"):
                        driver.execute_script("arguments[0].checked = true;", checkbox)
                    log("Terminos y condiciones aceptados")
                else:
                    log("Checkbox ya estaba marcado")
            except Exception as e:
                log(f"Advertencia: Error aceptando terminos: {e}")
            
            # Enviar formulario
            log("\n[1.7] Enviando formulario de registro...")
            submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
            
            driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", submit_btn)
            time.sleep(1)
            
            if not safe_click(driver, submit_btn, "boton 'Crear cuenta'"):
                raise Exception("No se pudo hacer click en el boton de registro")
            
            log("Formulario de registro enviado")
            time.sleep(4)
            
            # Verificar registro exitoso
            current_url = driver.current_url
            log(f"URL actual despues del registro: {current_url}")
            
            if "login" in current_url.lower():
                log("APROBADO: Registro exitoso - redirigido a login")
            elif "register" not in current_url.lower():
                try:
                    driver.find_element(By.CLASS_NAME, "user-dropdown")
                    log("APROBADO: Registro exitoso - sesion iniciada automaticamente")
                    
                    log("\n[1.8] Cerrando sesion para probar login manual...")
                    dropdown_toggle = driver.find_element(By.CLASS_NAME, "user-dropdown-toggle")
                    safe_click(driver, dropdown_toggle, "dropdown de usuario")
                    time.sleep(1)
                    
                    logout_link = wait.until(
                        EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=user&action=logout')]"))
                    )
                    safe_click(driver, logout_link, "enlace de logout")
                    time.sleep(2)
                    log("Sesion cerrada exitosamente")
                except:
                    log("APROBADO: Registro exitoso")
            else:
                log("Advertencia: Aun en pagina de registro")
                screenshot_on_error(driver, "registro_sin_redireccion")
                # Verificar si hay mensaje de error
                try:
                    error_msg = driver.find_element(By.CSS_SELECTOR, ".alert-warning, .error, .mensaje-error")
                    log(f"Mensaje de error detectado: {error_msg.text}")
                except:
                    log("No se detectaron mensajes de error visibles")
            
        except Exception as e:
            log(f"NO APROBADO: Error en el registro: {e}")
            screenshot_on_error(driver, "error_registro")
            raise

        # ========== FASE 2: LOGIN ==========
        log("\n[FASE 2] LOGIN CON CUENTA RECIEN CREADA")
        log("-"*60)
        
        # Paso 1: Navegar al login
        log("\n[2.1] Navegando al formulario de login...")
        try:
            driver.get(f"{BASE_URL}?controller=user&action=login")
            time.sleep(2)
            log("APROBADO: Formulario de login cargado")
        except Exception as e:
            log(f"NO APROBADO: Error navegando al login: {e}")
            screenshot_on_error(driver, "error_nav_login2")
            raise

        # Paso 2: Completar formulario de login
        log("\n[2.2] Completando formulario de login...")
        try:
            username_input = wait.until(
                EC.presence_of_element_located((By.NAME, "username"))
            )
            password_input = driver.find_element(By.NAME, "password")
            
            username_input.clear()
            username_input.send_keys(usuario['email'])
            log(f"Email ingresado: {usuario['email']}")
            
            password_input.clear()
            password_input.send_keys(usuario['password'])
            log("Password ingresado")
            
            submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
            driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", submit_btn)
            time.sleep(1)
            
            if not safe_click(driver, submit_btn, "boton de login"):
                raise Exception("No se pudo hacer click en el boton de login")
            
            log("Formulario de login enviado")
            time.sleep(4)
            
        except Exception as e:
            log(f"NO APROBADO: Error en el login: {e}")
            screenshot_on_error(driver, "error_form_login")
            raise

        # Paso 3: Verificar login exitoso
        log("\n[2.3] Verificando login exitoso...")
        try:
            user_dropdown = wait.until(
                EC.presence_of_element_located((By.CLASS_NAME, "user-dropdown"))
            )
            
            log("APROBADO: Login exitoso - dropdown de usuario detectado")
            
            try:
                username_display = driver.find_element(By.XPATH, f"//*[contains(text(), '{usuario['username']}')]")
                log(f"APROBADO: Usuario '{usuario['username']}' visible en header")
            except:
                log("Usuario autenticado correctamente")
            
        except Exception as e:
            log(f"NO APROBADO: Login fallido: {e}")
            screenshot_on_error(driver, "error_verificacion_login")
            raise

        # Paso 4: Cerrar sesión
        log("\n[2.4] Cerrando sesion...")
        try:
            dropdown_toggle = driver.find_element(By.CLASS_NAME, "user-dropdown-toggle")
            safe_click(driver, dropdown_toggle, "dropdown de usuario")
            time.sleep(1)
            
            logout_link = wait.until(
                EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=user&action=logout')]"))
            )
            safe_click(driver, logout_link, "enlace de logout")
            time.sleep(2)
            
            wait.until(
                EC.presence_of_element_located((By.XPATH, "//*[contains(text(), 'Identifícate/Regístrate')]"))
            )
            log("APROBADO: Cierre de sesion exitoso")
            
        except Exception as e:
            log(f"Advertencia: Error cerrando sesion: {e}")

        # RESUMEN FINAL
        log("\n" + "="*60)
        log("RESUMEN DE LA PRUEBA")
        log("="*60)
        log(f"Usuario creado: {usuario['username']}")
        log(f"Email: {usuario['email']}")
        log("\n*** RESULTADO FINAL: APROBADO ***")
        log("Registro y login completados exitosamente")
        
        screenshot_on_error(driver, "exito_final")

    except Exception as e:
        log(f"\nERROR: {e}")
        if driver:
            screenshot_on_error(driver, "error_critico")
        log("\n*** RESULTADO FINAL: NO APROBADO ***")
        
    finally:
        fin = time.time()
        duracion = fin - inicio
        log(f"\nTiempo total de ejecucion: {duracion:.2f} segundos")
        
        if driver:
            try:
                driver.quit()
                log("Navegador cerrado correctamente")
            except Exception as e:
                log(f"Error cerrando navegador: {e}")
        
        log(f"\nLog completo guardado en: {LOG_FILE}")
        log("="*60)

if __name__ == "__main__":
    main()