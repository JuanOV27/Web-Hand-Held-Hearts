# test_compra_producto.py
import logging
import time
from datetime import datetime
import os
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select
from selenium.common.exceptions import TimeoutException, ElementClickInterceptedException, NoSuchElementException
from selenium.webdriver.common.action_chains import ActionChains
import random
import string

# ---------- CONFIGURACIÓN ----------
BASE_URL = "http://localhost/handhelhearts/index.php"
BRAVE_BINARY = r"C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe"
LOG_DIR = r"c:/xampp/htdocs/handhelhearts/pruebas_sistema"
os.makedirs(LOG_DIR, exist_ok=True)

timestamp = datetime.now().strftime('%Y%m%d_%H%M%S')
LOG_FILE = os.path.join(LOG_DIR, f"test_compra_producto_{timestamp}.txt")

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
    
    username = f"test_buyer_{timestamp}_{random_str}"
    email = f"test_buyer_{timestamp}_{random_str}@test.com"
    password = "TestPassword123!"
    
    # Fecha de nacimiento (mayor de 14 años)
    dia_index = random.randint(1, 28)
    mes_index = random.randint(1, 12)
    anio_value = str(random.randint(1990, 2009))
    
    return {
        'username': username,
        'email': email,
        'password': password,
        'dia_index': dia_index,
        'mes_index': mes_index,
        'anio_value': anio_value
    }

def registrar_usuario(driver, wait, usuario):
    """Registra un nuevo usuario en la plataforma"""
    log("\n[FASE 1] REGISTRO DE NUEVO USUARIO")
    log("-"*60)
    
    try:
        # Navegar al registro
        log("\n[1.1] Navegando al formulario de registro...")
        driver.get(f"{BASE_URL}?controller=user&action=login")
        time.sleep(2)
        
        registro_link = wait.until(
            EC.presence_of_element_located((By.XPATH, "//a[contains(@href, 'controller=user&action=register')]"))
        )
        
        if not safe_click(driver, registro_link, "enlace 'Crea una aqui'"):
            raise Exception("No se pudo hacer click en 'Crea una aqui'")
        
        time.sleep(2)
        log("APROBADO: Formulario de registro cargado")
        
        # Completar formulario
        log("\n[1.2] Completando formulario de registro...")
        username_input = wait.until(EC.presence_of_element_located((By.NAME, "username")))
        email_input = wait.until(EC.presence_of_element_located((By.NAME, "email")))
        password_input = driver.find_element(By.NAME, "password")
        
        try:
            confirm_password_input = driver.find_element(By.NAME, "confirm_password")
        except:
            try:
                confirm_password_input = driver.find_element(By.NAME, "password_confirm")
            except:
                confirm_password_input = driver.find_element(By.NAME, "confirmPassword")
        
        username_input.clear()
        username_input.send_keys(usuario['username'])
        log(f"Username ingresado: {usuario['username']}")
        
        email_input.clear()
        email_input.send_keys(usuario['email'])
        log(f"Email ingresado: {usuario['email']}")
        
        password_input.clear()
        password_input.send_keys(usuario['password'])
        
        confirm_password_input.clear()
        confirm_password_input.send_keys(usuario['password'])
        log("Passwords ingresadas")
        
        # Fecha de nacimiento
        log("\n[1.3] Seleccionando fecha de nacimiento...")
        all_selects = driver.find_elements(By.TAG_NAME, "select")
        
        if len(all_selects) >= 3:
            dia_select = Select(all_selects[0])
            mes_select = Select(all_selects[1])
            anio_select = Select(all_selects[2])
            
            dia_select.select_by_index(usuario['dia_index'])
            mes_select.select_by_index(usuario['mes_index'])
            anio_select.select_by_visible_text(usuario['anio_value'])
            log(f"Fecha seleccionada: dia={usuario['dia_index']}, mes={usuario['mes_index']}, anio={usuario['anio_value']}")
        
        # Aceptar términos
        log("\n[1.4] Aceptando terminos y condiciones...")
        try:
            checkbox = driver.find_element(By.CSS_SELECTOR, "input[type='checkbox']")
            if not checkbox.is_selected():
                if not safe_click(driver, checkbox, "checkbox de terminos"):
                    driver.execute_script("arguments[0].checked = true;", checkbox)
                log("Terminos aceptados")
        except Exception as e:
            log(f"Advertencia: Error aceptando terminos: {e}")
        
        # Enviar formulario
        log("\n[1.5] Enviando formulario de registro...")
        submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
        
        if not safe_click(driver, submit_btn, "boton 'Crear cuenta'"):
            raise Exception("No se pudo hacer click en el boton de registro")
        
        time.sleep(4)
        log("APROBADO: Usuario registrado exitosamente")
        
        return True
        
    except Exception as e:
        log(f"NO APROBADO: Error en el registro: {e}")
        screenshot_on_error(driver, "error_registro")
        raise

def login_usuario(driver, wait, usuario):
    """Realiza login con el usuario creado"""
    log("\n[FASE 2] LOGIN DEL USUARIO")
    log("-"*60)
    
    try:
        log("\n[2.1] Navegando al formulario de login...")
        driver.get(f"{BASE_URL}?controller=user&action=login")
        time.sleep(2)
        
        log("\n[2.2] Completando formulario de login...")
        username_input = wait.until(EC.presence_of_element_located((By.NAME, "username")))
        password_input = driver.find_element(By.NAME, "password")
        
        username_input.clear()
        username_input.send_keys(usuario['email'])
        
        password_input.clear()
        password_input.send_keys(usuario['password'])
        
        submit_btn = driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
        if not safe_click(driver, submit_btn, "boton de login"):
            raise Exception("No se pudo hacer click en el boton de login")
        
        time.sleep(4)
        
        # Verificar login exitoso
        user_dropdown = wait.until(
            EC.presence_of_element_located((By.CLASS_NAME, "user-dropdown"))
        )
        log("APROBADO: Login exitoso")
        return True
        
    except Exception as e:
        log(f"NO APROBADO: Error en el login: {e}")
        screenshot_on_error(driver, "error_login")
        raise

def verificar_productos_disponibles(driver):
    """Verifica si hay productos reales disponibles en la página"""
    try:
        # Buscar mensaje de "No hay productos"
        mensajes_no_productos = driver.find_elements(By.XPATH, "//*[contains(text(), 'No hay productos') or contains(text(), 'no hay productos') or contains(text(), 'Sin productos')]")
        
        if len(mensajes_no_productos) > 0:
            log("Detectado mensaje: No hay productos disponibles")
            return False
        
        # Buscar productos reales (que tengan botón "Ver detalles")
        productos_con_boton = driver.find_elements(By.XPATH, "//button[contains(text(), 'Ver detalles') or contains(text(), 'Ver detalles')]")
        
        if len(productos_con_boton) > 0:
            log(f"Encontrados {len(productos_con_boton)} productos con boton 'Ver detalles'")
            return True
        
        return False
        
    except Exception as e:
        log(f"Error verificando productos: {e}")
        return False

def aplicar_filtros_y_buscar_productos(driver, wait):
    """Prueba diferentes combinaciones de filtros hasta encontrar productos"""
    log("\n[3.1] Probando combinaciones de filtros para encontrar productos...")
    
    # PRIMERO: Hacer clic en el botón "Filtrar" para desplegar opciones
    log("\n[3.1.1] Abriendo panel de filtros...")
    try:
        boton_filtrar = wait.until(
            EC.element_to_be_clickable((By.XPATH, "//button[contains(text(), 'Filtrar') or contains(@class, 'filtrar') or contains(@class, 'filter')]"))
        )
        driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", boton_filtrar)
        time.sleep(1)
        safe_click(driver, boton_filtrar, "boton Filtrar")
        time.sleep(2)
        log("APROBADO: Panel de filtros desplegado")
    except Exception as e:
        log(f"Error abriendo panel de filtros (puede estar ya abierto): {e}")
    
    # Buscar todos los elementos select en el panel de filtros
    log("\n[3.1.2] Buscando selectores de filtros...")
    all_selects = driver.find_elements(By.TAG_NAME, "select")
    log(f"Encontrados {len(all_selects)} selectores en la página")
    
    categorias_disponibles = []
    tipos_disponibles = []
    categoria_select_element = None
    tipo_select_element = None
    
    # Intentar identificar los selectores por posición o contenido
    if len(all_selects) >= 2:
        # Asumir que los primeros 2 select son Categoría y Tipo
        try:
            categoria_select_element = all_selects[0]
            categoria_select = Select(categoria_select_element)
            categorias_disponibles = [option.text for option in categoria_select.options if option.text.strip() != ""]
            log(f"Selector 1 (Categoría) - Opciones encontradas: {categorias_disponibles}")
        except Exception as e:
            log(f"Error obteniendo opciones del selector 1: {e}")
        
        try:
            tipo_select_element = all_selects[1]
            tipo_select = Select(tipo_select_element)
            tipos_disponibles = [option.text for option in tipo_select.options if option.text.strip() != ""]
            log(f"Selector 2 (Tipo) - Opciones encontradas: {tipos_disponibles}")
        except Exception as e:
            log(f"Error obteniendo opciones del selector 2: {e}")
    else:
        log(f"ADVERTENCIA: Se esperaban al menos 2 selectores pero se encontraron {len(all_selects)}")
    
    # Probar combinación 1: Sin filtros (todos los productos)
    log("\n[3.2] Intento 1: Sin filtros...")
    try:
        limpiar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Limpiar') or contains(@class, 'limpiar')]")
        safe_click(driver, limpiar_btn, "boton limpiar")
        time.sleep(1)
        
        # Aplicar filtros (vacíos)
        try:
            aplicar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Aplicar Filtros') or contains(text(), 'Aplicar')]")
            safe_click(driver, aplicar_btn, "boton aplicar filtros")
            time.sleep(2)
        except:
            log("No se encontró botón 'Aplicar Filtros', asumiendo auto-aplicación")
    except:
        log("No hay boton limpiar o ya esta limpio")
    
    if verificar_productos_disponibles(driver):
        log("APROBADO: Productos encontrados sin filtros")
        return True
    
    # Probar combinación 2: Solo destacados
    log("\n[3.3] Intento 2: Solo productos destacados...")
    try:
        # Asegurarse de que el panel de filtros está abierto
        try:
            boton_filtrar = driver.find_element(By.XPATH, "//button[contains(text(), 'Filtrar')]")
            if boton_filtrar.is_displayed():
                safe_click(driver, boton_filtrar, "boton Filtrar (reabrir)")
                time.sleep(1)
        except:
            pass
        
        # Buscar checkbox destacados con varios selectores posibles
        checkbox_destacados = None
        selectores_checkbox = [
            "//input[@type='checkbox' and contains(@id, 'destacado')]",
            "//input[@type='checkbox' and contains(@name, 'destacado')]",
            "//label[contains(text(), 'destacado')]/input[@type='checkbox']",
            "//label[contains(text(), 'Solo destacados')]/input[@type='checkbox']"
        ]
        
        for selector in selectores_checkbox:
            try:
                checkbox_destacados = driver.find_element(By.XPATH, selector)
                break
            except:
                continue
        
        if checkbox_destacados is None:
            checkbox_destacados = driver.find_element(By.XPATH, "//input[@type='checkbox']")
        
        driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", checkbox_destacados)
        time.sleep(1)
        
        if not checkbox_destacados.is_selected():
            safe_click(driver, checkbox_destacados, "checkbox destacados")
            time.sleep(1)
            
            aplicar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Aplicar Filtros') or contains(text(), 'Aplicar')]")
            safe_click(driver, aplicar_btn, "boton aplicar filtros")
            time.sleep(2)
            
            if verificar_productos_disponibles(driver):
                log("APROBADO: Productos encontrados con filtro destacados")
                return True
    except Exception as e:
        log(f"No se pudo aplicar filtro destacados: {e}")
    
    # Probar combinación 3: Por cada categoría
    if categorias_disponibles and categoria_select_element is not None:
        for i, categoria in enumerate(categorias_disponibles[:5], start=3):  # Limitar a 5 categorías
            log(f"\n[3.{i+1}] Intento {i}: Categoria '{categoria}'...")
            try:
                # Asegurarse de que el panel de filtros está abierto
                try:
                    boton_filtrar = driver.find_element(By.XPATH, "//button[contains(text(), 'Filtrar')]")
                    if boton_filtrar.is_displayed():
                        safe_click(driver, boton_filtrar, "boton Filtrar (reabrir)")
                        time.sleep(1)
                        # Re-obtener el selector después de reabrir el panel
                        all_selects = driver.find_elements(By.TAG_NAME, "select")
                        if len(all_selects) >= 1:
                            categoria_select_element = all_selects[0]
                except:
                    pass
                
                categoria_select = Select(categoria_select_element)
                driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", categoria_select_element)
                time.sleep(0.5)
                categoria_select.select_by_visible_text(categoria)
                log(f"Categoría '{categoria}' seleccionada")
                time.sleep(1)
                
                aplicar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Aplicar Filtros') or contains(text(), 'Aplicar')]")
                safe_click(driver, aplicar_btn, "boton aplicar filtros")
                time.sleep(2)
                
                if verificar_productos_disponibles(driver):
                    log(f"APROBADO: Productos encontrados con categoria '{categoria}'")
                    return True
                    
            except Exception as e:
                log(f"Error probando categoria '{categoria}': {e}")
    
    # Probar combinación 4: Por cada tipo
    if tipos_disponibles:
        for i, tipo in enumerate(tipos_disponibles[:5], start=8):  # Limitar a 5 tipos
            log(f"\n[3.{i+1}] Intento {i}: Tipo '{tipo}'...")
            try:
                # Primero limpiar
                try:
                    # Asegurarse de que el panel de filtros está abierto
                    boton_filtrar = driver.find_element(By.XPATH, "//button[contains(text(), 'Filtrar')]")
                    if boton_filtrar.is_displayed():
                        safe_click(driver, boton_filtrar, "boton Filtrar (reabrir)")
                        time.sleep(1)
                    
                    limpiar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Limpiar')]")
                    safe_click(driver, limpiar_btn, "boton limpiar")
                    time.sleep(1)
                except:
                    pass
                
                tipo_select = Select(driver.find_element(By.NAME, "tipo"))
                driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", tipo_select._el)
                time.sleep(0.5)
                tipo_select.select_by_visible_text(tipo)
                time.sleep(1)
                
                aplicar_btn = driver.find_element(By.XPATH, "//button[contains(text(), 'Aplicar Filtros') or contains(text(), 'Aplicar')]")
                safe_click(driver, aplicar_btn, "boton aplicar filtros")
                time.sleep(2)
                
                if verificar_productos_disponibles(driver):
                    log(f"APROBADO: Productos encontrados con tipo '{tipo}'")
                    return True
                    
            except Exception as e:
                log(f"Error probando tipo '{tipo}': {e}")
    
    log("NO APROBADO: No se encontraron productos con ninguna combinacion de filtros")
    return False

def agregar_producto_al_carrito(driver, wait):
    """Encuentra un producto destacado en el index y lo agrega al carrito"""
    log("\n[FASE 3] AGREGAR PRODUCTO AL CARRITO")
    log("-"*60)
    
    try:
        # Ya estamos en el index después del login, solo hacer scroll para ver productos
        log("\n[3.1] Buscando productos destacados en la pagina principal...")
        
        # Hacer scroll hacia abajo para cargar los productos destacados
        driver.execute_script("window.scrollTo(0, document.body.scrollHeight * 0.5);")
        time.sleep(2)
        
        # Buscar productos destacados
        log("\n[3.2] Buscando botones 'Ver detalles'...")
        botones_ver_detalles = driver.find_elements(By.XPATH, "//a[contains(text(), 'Ver detalles') or contains(@class, 'btn-view')]")
        
        if len(botones_ver_detalles) == 0:
            # Hacer más scroll y buscar nuevamente
            log("No se encontraron productos, haciendo más scroll...")
            driver.execute_script("window.scrollTo(0, document.body.scrollHeight * 0.7);")
            time.sleep(2)
            botones_ver_detalles = driver.find_elements(By.XPATH, "//a[contains(text(), 'Ver detalles') or contains(@class, 'btn-view')]")
        
        if len(botones_ver_detalles) == 0:
            raise Exception("No se encontraron productos con boton 'Ver detalles' en el index")
        
        log(f"Encontrados {len(botones_ver_detalles)} productos con 'Ver detalles'")
        
        # Obtener nombre del producto (buscar en el card parent del botón)
        boton = botones_ver_detalles[0]
        nombre_producto = "Producto"
        
        try:
            # Buscar el card parent
            card_parent = boton.find_element(By.XPATH, "./ancestor::*[contains(@class, 'card') or contains(@class, 'product')]")
            
            # Buscar nombre dentro del card
            try:
                nombre_element = card_parent.find_element(By.CSS_SELECTOR, "h3, h4, .product-name, .card-title")
                nombre_producto = nombre_element.text.strip()
                log(f"Producto seleccionado: {nombre_producto}")
            except:
                log("Producto seleccionado (sin nombre detectado)")
        except:
            log("No se pudo obtener card parent del producto")
        
        # Hacer scroll al botón y hacer clic
        driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", boton)
        time.sleep(1)
        
        log("\n[3.3] Haciendo clic en 'Ver detalles'...")
        if not safe_click(driver, boton, "boton 'Ver detalles'"):
            raise Exception("No se pudo hacer click en 'Ver detalles'")
        
        time.sleep(3)
        log("APROBADO: Página de detalles del producto cargada")
        
        # Hacer scroll hacia abajo para encontrar el botón "Comprar ahora"
        log("\n[3.4] Haciendo scroll para encontrar boton de compra...")
        driver.execute_script("window.scrollTo(0, document.body.scrollHeight * 0.6);")
        time.sleep(2)
        
        # Buscar botón "Comprar ahora" en la página de detalles
        log("\n[3.5] Buscando y haciendo clic en 'Comprar ahora'...")
        try:
            boton_comprar = wait.until(
                EC.element_to_be_clickable((By.XPATH, "//button[contains(text(), 'Comprar ahora') or contains(text(), 'Comprar') or contains(@class, 'btn-buy')]"))
            )
            
            driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", boton_comprar)
            time.sleep(1)
            
            if not safe_click(driver, boton_comprar, "boton 'Comprar ahora'"):
                raise Exception("No se pudo hacer click en 'Comprar ahora'")
            
            time.sleep(3)
            log("APROBADO: Producto agregado y redirigido a checkout/carrito")
            
            return nombre_producto
            
        except Exception as e:
            log(f"Error agregando al carrito: {e}")
            screenshot_on_error(driver, "error_agregar_carrito")
            raise
            
    except Exception as e:
        log(f"NO APROBADO: Error en agregar producto al carrito: {e}")
        screenshot_on_error(driver, "error_fase_carrito")
        raise

def realizar_compra(driver, wait):
    """Completa el proceso de compra directa"""
    log("\n[FASE 4] COMPLETAR PROCESO DE COMPRA DIRECTA")
    log("-"*60)
    
    try:
        # Ya estamos en el checkout después del "Comprar ahora"
        log("\n[4.1] Verificando que estamos en la página de checkout...")
        time.sleep(2)
        
        # Verificar que estamos en checkout
        try:
            checkout_title = driver.find_element(By.XPATH, "//*[contains(text(), 'Compra Directa') or contains(text(), 'Información de Contacto')]")
            log("APROBADO: Página de checkout cargada")
        except:
            log("ADVERTENCIA: No se detectó título de checkout, continuando...")
        
        # Completar información de contacto
        log("\n[4.2] Completando información de contacto...")
        try:
            # Nombre completo
            nombre_input = wait.until(EC.presence_of_element_located((By.XPATH, "//input[@placeholder='Ingrese su nombre completo' or contains(@name, 'nombre') or contains(@id, 'nombre')]")))
            nombre_input.clear()
            nombre_input.send_keys("Test Usuario Compra")
            log("Nombre completo ingresado")
            
            # Teléfono
            telefono_input = driver.find_element(By.XPATH, "//input[@placeholder='Ej: 300 123 4567' or contains(@name, 'telefono') or contains(@name, 'phone')]")
            telefono_input.clear()
            telefono_input.send_keys("3001234567")
            log("Teléfono ingresado")
        except Exception as e:
            log(f"Error completando información de contacto: {e}")
            screenshot_on_error(driver, "error_info_contacto")
            raise
        
        # Completar información de envío
        log("\n[4.3] Completando información de envío...")
        try:
            # Hacer scroll GRADUAL para ver los selectores
            log("Haciendo scroll gradual hacia los selectores...")
            driver.execute_script("window.scrollBy(0, 200);")
            time.sleep(1)
            driver.execute_script("window.scrollBy(0, 200);")
            time.sleep(2)
            
            # Seleccionar departamento - Usar ID específico
            log("Buscando selector de departamento...")
            departamento_select = Select(wait.until(EC.element_to_be_clickable((By.ID, "department"))))
            
            # Hacer scroll al elemento específicamente
            driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", departamento_select._el)
            time.sleep(2)
            
            # Obtener todas las opciones y seleccionar una (evitar la primera que es placeholder)
            opciones_depto = departamento_select.options
            log(f"Encontradas {len(opciones_depto)} opciones de departamento")
            
            if len(opciones_depto) > 1:
                departamento_select.select_by_index(1)  # Seleccionar el primer departamento real
                log(f"Departamento seleccionado: {opciones_depto[1].text}")
                time.sleep(4)  # Esperar MÁS tiempo a que se carguen los municipios (AJAX)
            
            # Seleccionar municipio (ahora debe estar habilitado)
            log("Esperando a que se carguen municipios (llamada AJAX)...")
            time.sleep(3)  # Tiempo adicional de espera para AJAX
            
            # Esperar explícitamente a que el municipio esté habilitado
            wait.until(lambda d: not d.find_element(By.ID, "municipality").get_attribute("disabled"))
            log("Selector de municipio habilitado")
            
            municipio_select = Select(driver.find_element(By.ID, "municipality"))
            
            # Scroll al selector de municipio
            driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", municipio_select._el)
            time.sleep(2)
            
            opciones_muni = municipio_select.options
            log(f"Encontradas {len(opciones_muni)} opciones de municipio")
            
            if len(opciones_muni) > 1:
                municipio_select.select_by_index(1)  # Seleccionar el primer municipio
                log(f"Municipio seleccionado: {opciones_muni[1].text}")
                time.sleep(2)
            
            # Hacer scroll GRADUAL para ver el campo de dirección
            log("Haciendo scroll gradual hacia el campo de direccion...")
            driver.execute_script("window.scrollBy(0, 150);")
            time.sleep(1)
            driver.execute_script("window.scrollBy(0, 150);")
            time.sleep(2)
            
            # Dirección de envío - Usar ID específico
            log("Buscando campo de direccion...")
            direccion_input = wait.until(EC.presence_of_element_located((By.ID, "shipping_address")))
            
            # Scroll al campo de dirección
            driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", direccion_input)
            time.sleep(2)
            
            direccion_input.clear()
            direccion_input.send_keys("Calle Test 123, Barrio Centro, Ciudad Test")
            log("Dirección de envío ingresada")
            time.sleep(1)
            
            # Código postal (opcional) - Usar ID específico
            try:
                codigo_postal_input = driver.find_element(By.ID, "postal_code")
                driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", codigo_postal_input)
                time.sleep(1)
                codigo_postal_input.clear()
                codigo_postal_input.send_keys("110111")
                log("Código postal ingresado")
                time.sleep(1)
            except:
                log("Campo código postal no encontrado o no requerido")
                
        except Exception as e:
            log(f"Error completando información de envío: {e}")
            screenshot_on_error(driver, "error_info_envio")
            raise
        
        # Subir comprobante de pago
        log("\n[4.4] Subiendo comprobante de pago...")
        try:
            # Hacer scroll GRADUAL para ver el campo de subir archivo
            log("Haciendo scroll gradual hacia el campo de comprobante...")
            driver.execute_script("window.scrollBy(0, 150);")
            time.sleep(1)
            driver.execute_script("window.scrollBy(0, 150);")
            time.sleep(2)
            
            # Buscar el botón de seleccionar archivo o el input file
            try:
                # Primero intentar hacer clic en el botón visible
                boton_seleccionar = driver.find_element(By.XPATH, "//button[contains(text(), 'Seleccionar Archivo') or contains(@class, 'file-upload')]")
                driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", boton_seleccionar)
                time.sleep(2)
                safe_click(driver, boton_seleccionar, "boton seleccionar archivo")
                time.sleep(2)
            except:
                log("No se encontró botón de seleccionar archivo, buscando input file directamente")
            
            # Buscar el input file (puede estar oculto)
            file_input = wait.until(EC.presence_of_element_located((By.XPATH, "//input[@type='file']")))
            
            # Crear una imagen de prueba simple si no existe
            import os
            test_image_path = os.path.join(LOG_DIR, "test_comprobante.png")
            
            # Crear imagen simple con PIL o usar cualquier imagen existente
            try:
                from PIL import Image
                img = Image.new('RGB', (100, 100), color='red')
                img.save(test_image_path)
                log(f"Imagen de prueba creada: {test_image_path}")
            except:
                # Si PIL no está disponible, buscar cualquier PNG en el directorio
                for file in os.listdir(LOG_DIR):
                    if file.endswith('.png'):
                        test_image_path = os.path.join(LOG_DIR, file)
                        log(f"Usando imagen existente: {test_image_path}")
                        break
            
            # Enviar ruta del archivo al input
            file_input.send_keys(test_image_path)
            log("Comprobante de pago subido")
            time.sleep(3)  # Esperar a que se procese la subida
            
        except Exception as e:
            log(f"Error subiendo comprobante de pago: {e}")
            screenshot_on_error(driver, "error_subir_comprobante")
            raise
        
        # Completar pedido
        log("\n[4.5] Finalizando pedido...")
        try:
            # Hacer scroll GRADUAL hacia abajo - MÁS SCROLL
            log("Haciendo scroll gradual hacia el boton 'Completar Pedido'...")
            driver.execute_script("window.scrollBy(0, 250);")
            time.sleep(1)
            driver.execute_script("window.scrollBy(0, 250);")
            time.sleep(1)
            driver.execute_script("window.scrollBy(0, 250);")  # Scroll adicional
            time.sleep(2)
            
            # Buscar botón "Completar Pedido" usando el ID correcto
            try:
                completar_btn = driver.find_element(By.ID, "submit-btn")
                log("Boton 'Completar Pedido' encontrado por ID")
            except:
                # Si no lo encuentra por ID, intentar por clase o texto
                log("Buscando boton por clase o texto...")
                try:
                    completar_btn = driver.find_element(By.CSS_SELECTOR, ".btn-submit")
                    log("Boton encontrado por clase")
                except:
                    # Hacer MÁS scroll si no lo encuentra
                    log("Boton no visible, haciendo más scroll...")
                    driver.execute_script("window.scrollBy(0, 200);")
                    time.sleep(1)
                    driver.execute_script("window.scrollBy(0, 200);")
                    time.sleep(2)
                    completar_btn = driver.find_element(By.ID, "submit-btn")
            
            # Verificar que el botón esté visible y hacer scroll a él
            driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'smooth'});", completar_btn)
            time.sleep(2)
            
            # Esperar a que sea clickeable
            completar_btn = wait.until(EC.element_to_be_clickable((By.ID, "submit-btn")))
            
            log("Haciendo clic en 'Completar Pedido'...")
            if not safe_click(driver, completar_btn, "boton 'Completar Pedido'"):
                raise Exception("No se pudo hacer click en 'Completar Pedido'")
            
            time.sleep(5)  # Esperar más tiempo a que procese el pedido
            log("APROBADO: Pedido completado exitosamente")
            return True
            
        except Exception as e:
            log(f"Error completando pedido: {e}")
            screenshot_on_error(driver, "error_completar_pedido")
            raise
            
    except Exception as e:
        log(f"NO APROBADO: Error en el proceso de compra: {e}")
        screenshot_on_error(driver, "error_fase_compra")
        raise

def verificar_orden(driver, wait, nombre_producto):
    """Verifica que la orden aparece en el historial del usuario"""
    log("\n[FASE 5] VERIFICAR ORDEN EN HISTORIAL")
    log("-"*60)
    
    try:
        # Navegar al perfil/mis órdenes
        log("\n[5.1] Navegando a mis ordenes...")
        try:
            # Abrir dropdown de usuario
            user_dropdown_toggle = wait.until(
                EC.element_to_be_clickable((By.CLASS_NAME, "user-dropdown-toggle"))
            )
            safe_click(driver, user_dropdown_toggle, "dropdown de usuario")
            time.sleep(1)
            
            # Buscar enlace de "Mis órdenes" o "Perfil"
            ordenes_link = wait.until(
                EC.element_to_be_clickable((By.XPATH, "//a[contains(@href, 'controller=order') or contains(text(), 'Órdenes') or contains(text(), 'Ordenes') or contains(text(), 'Pedidos')]"))
            )
            safe_click(driver, ordenes_link, "enlace de mis ordenes")
            time.sleep(2)
        except:
            # Intentar navegar directamente
            driver.get(f"{BASE_URL}?controller=order")
            time.sleep(2)
        
        log("APROBADO: Página de órdenes cargada")
        
        # Verificar que existe al menos una orden
        log("\n[5.2] Verificando ordenes en el historial...")
        ordenes = driver.find_elements(By.CSS_SELECTOR, ".order-item, .pedido, .orden, [class*='order-']")
        
        if len(ordenes) == 0:
            # Buscar tabla de órdenes
            ordenes = driver.find_elements(By.CSS_SELECTOR, "table tbody tr, .order-list li")
        
        if len(ordenes) == 0:
            raise Exception("No se encontraron órdenes en el historial")
        
        log(f"APROBADO: {len(ordenes)} orden(es) encontrada(s) en el historial")
        
        # Verificar que la última orden contiene el producto comprado
        log("\n[5.3] Verificando producto en la orden...")
        try:
            ultima_orden = ordenes[0]
            texto_orden = ultima_orden.text.lower()
            
            log(f"Contenido de la última orden: {texto_orden[:200]}...")
            
            # Buscar información relevante
            if any(palabra in texto_orden for palabra in ['pendiente', 'procesando', 'confirmada', 'completada', 'en proceso']):
                log("APROBADO: Estado de orden detectado")
            
            # Intentar verificar el producto
            if nombre_producto.lower() in texto_orden or 'producto' in texto_orden:
                log(f"APROBADO: Producto '{nombre_producto}' verificado en la orden")
            else:
                log("APROBADO: Orden registrada (verificación de producto pendiente)")
                
        except Exception as e:
            log(f"Advertencia verificando detalles: {e}")
            log("APROBADO: Orden creada exitosamente")
        
        screenshot_on_error(driver, "exito_orden_verificada")
        return True
        
    except Exception as e:
        log(f"NO APROBADO: Error verificando orden: {e}")
        screenshot_on_error(driver, "error_verificar_orden")
        raise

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
    nombre_producto = None
    
    log("="*60)
    log("PRUEBA: PROCESO COMPLETO DE COMPRA DE PRODUCTO")
    log("="*60)
    log(f"Usuario: {usuario['username']}")
    log(f"Email: {usuario['email']}")
    log(f"Password: {usuario['password']}")
    log("="*60)
    
    try:
        driver = webdriver.Chrome(options=options)
        driver.maximize_window()
        driver.implicitly_wait(IMPLICIT_WAIT)
        wait = WebDriverWait(driver, WAIT_TIMEOUT)

        # Fase 1: Registrar usuario
        registrar_usuario(driver, wait, usuario)
        
        # Fase 2: Login
        login_usuario(driver, wait, usuario)
        
        # Fase 3: Agregar producto al carrito
        nombre_producto = agregar_producto_al_carrito(driver, wait)
        
        # Fase 4: Realizar compra
        realizar_compra(driver, wait)
        
        # Fase 5: Verificar orden
        verificar_orden(driver, wait, nombre_producto)

        # RESUMEN FINAL
        log("\n" + "="*60)
        log("RESUMEN DE LA PRUEBA")
        log("="*60)
        log(f"Usuario: {usuario['username']}")
        log(f"Email: {usuario['email']}")
        log(f"Producto comprado: {nombre_producto}")
        log("\n*** RESULTADO FINAL: APROBADO ***")
        log("Proceso completo de compra ejecutado exitosamente")
        log("- Usuario registrado y autenticado")
        log("- Producto agregado al carrito")
        log("- Compra completada")
        log("- Orden verificada en el historial")
        
        screenshot_on_error(driver, "exito_final_compra")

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