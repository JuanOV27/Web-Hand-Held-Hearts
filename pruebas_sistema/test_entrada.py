# test_pagina_principal.py
import logging
import time
from datetime import datetime
import os
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ---------- CONFIGURACIÓN ----------
BASE_URL = "http://localhost/handhelhearts/index.php"
BRAVE_BINARY = r"C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe"
LOG_DIR = r"c:/xampp/htdocs/handhelhearts/pruebas_sistema"
os.makedirs(LOG_DIR, exist_ok=True)
LOG_FILE = os.path.join(LOG_DIR, f"test_pagina_principal_{datetime.now().strftime('%Y%m%d_%H%M%S')}.txt")

WAIT_TIMEOUT = 10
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
    pruebas_pasadas = 0
    pruebas_totales = 0
    
    try:
        driver = webdriver.Chrome(options=options)
        driver.maximize_window()
        driver.implicitly_wait(IMPLICIT_WAIT)
        wait = WebDriverWait(driver, WAIT_TIMEOUT)

        log("="*60)
        log("INICIANDO PRUEBA DE PAGINA PRINCIPAL")
        log("="*60)
        
        # ----- PRUEBA 1: Cargar página -----
        pruebas_totales += 1
        log("\n[PRUEBA 1] Cargando pagina principal...")
        try:
            driver.get(BASE_URL)
            time.sleep(2)
            log("APROBADO: Pagina cargada correctamente")
            pruebas_pasadas += 1
        except Exception as e:
            log(f"NO APROBADO: Error al cargar pagina: {e}")
            screenshot_on_error(driver, "error_carga")

        # ----- PRUEBA 2: Verificar título -----
        pruebas_totales += 1
        log("\n[PRUEBA 2] Verificando titulo de la pagina...")
        try:
            wait.until(lambda d: d.title != "")
            titulo = driver.title
            if titulo and titulo.strip() != "":
                log(f"APROBADO: Titulo detectado: '{titulo}'")
                pruebas_pasadas += 1
            else:
                log(f"NO APROBADO: Titulo vacio o invalido")
                screenshot_on_error(driver, "titulo_invalido")
        except Exception as e:
            log(f"NO APROBADO: Error verificando titulo: {e}")
            screenshot_on_error(driver, "error_titulo")

        # ----- PRUEBA 3: Verificar header (logo) -----
        pruebas_totales += 1
        log("\n[PRUEBA 3] Verificando header (logo)...")
        try:
            logo = wait.until(
                EC.presence_of_element_located((By.CSS_SELECTOR, ".logo img"))
            )
            if logo:
                log("APROBADO: Logo del header encontrado")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Logo no encontrado")
                screenshot_on_error(driver, "sin_logo")
        except Exception as e:
            log(f"NO APROBADO: Error verificando logo: {e}")
            screenshot_on_error(driver, "error_logo")

        # ----- PRUEBA 4: Verificar barra de búsqueda -----
        pruebas_totales += 1
        log("\n[PRUEBA 4] Verificando barra de busqueda...")
        try:
            search_bar = driver.find_element(By.CSS_SELECTOR, ".search-bar input[name='query']")
            if search_bar:
                log("APROBADO: Barra de busqueda encontrada")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Barra de busqueda no encontrada")
        except Exception as e:
            log(f"NO APROBADO: Error verificando barra de busqueda: {e}")
            screenshot_on_error(driver, "error_busqueda")

        # ----- PRUEBA 5: Verificar carrusel principal -----
        pruebas_totales += 1
        log("\n[PRUEBA 5] Verificando carrusel principal...")
        try:
            carrusel = wait.until(
                EC.presence_of_element_located((By.ID, "heroCarousel"))
            )
            if carrusel:
                log("APROBADO: Carrusel principal encontrado")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Carrusel no encontrado")
                screenshot_on_error(driver, "sin_carrusel")
        except Exception as e:
            log(f"NO APROBADO: Error verificando carrusel: {e}")
            screenshot_on_error(driver, "error_carrusel")

        # ----- PRUEBA 6: Verificar título del carrusel -----
        pruebas_totales += 1
        log("\n[PRUEBA 6] Verificando titulo del banner principal...")
        try:
            titulo_hero = driver.find_element(By.CSS_SELECTOR, ".hero-content h1")
            if titulo_hero and "Hand Held Hearts" in titulo_hero.text:
                log(f"APROBADO: Titulo del banner encontrado: '{titulo_hero.text}'")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Titulo del banner no encontrado o incorrecto")
                screenshot_on_error(driver, "error_titulo_banner")
        except Exception as e:
            log(f"NO APROBADO: Error verificando titulo del banner: {e}")
            screenshot_on_error(driver, "error_titulo_banner")

        # ----- PRUEBA 7: Verificar botones del hero -----
        pruebas_totales += 1
        log("\n[PRUEBA 7] Verificando botones de accion del hero...")
        try:
            boton_catalogo = driver.find_element(By.CSS_SELECTOR, ".btn-hero-primary")
            boton_ofertas = driver.find_element(By.CSS_SELECTOR, ".btn-hero-secondary")
            if boton_catalogo and boton_ofertas:
                log("APROBADO: Botones 'Ver Catalogo' y 'Ver Ofertas' encontrados")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Botones de accion no encontrados")
        except Exception as e:
            log(f"NO APROBADO: Error verificando botones del hero: {e}")
            screenshot_on_error(driver, "error_botones_hero")

        # ----- PRUEBA 8: Verificar sección de categorías -----
        pruebas_totales += 1
        log("\n[PRUEBA 8] Verificando seccion de categorias...")
        try:
            categorias = driver.find_element(By.CSS_SELECTOR, ".categories-section")
            if categorias:
                log("APROBADO: Seccion de categorias encontrada")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Seccion de categorias no encontrada")
        except Exception as e:
            log(f"NO APROBADO: Error verificando categorias: {e}")
            screenshot_on_error(driver, "error_categorias")

        # ----- PRUEBA 9: Verificar navegación principal -----
        pruebas_totales += 1
        log("\n[PRUEBA 9] Verificando menu de navegacion principal...")
        try:
            nav = driver.find_element(By.CSS_SELECTOR, ".main-nav")
            enlaces_nav = nav.find_elements(By.CSS_SELECTOR, ".nav-item")
            if len(enlaces_nav) >= 4:  # Catálogo, Novedades, Ofertas, Contacto, Sobre Nosotros
                log(f"APROBADO: Menu de navegacion encontrado con {len(enlaces_nav)} enlaces")
                pruebas_pasadas += 1
            else:
                log(f"NO APROBADO: Menu incompleto. Enlaces encontrados: {len(enlaces_nav)}")
                screenshot_on_error(driver, "menu_incompleto")
        except Exception as e:
            log(f"NO APROBADO: Error verificando navegacion: {e}")
            screenshot_on_error(driver, "error_navegacion")

        # ----- PRUEBA 10: Verificar enlace de login en header -----
        pruebas_totales += 1
        log("\n[PRUEBA 10] Verificando enlace de login en header...")
        try:
            login_link = driver.find_element(By.XPATH, "//a[contains(@href, 'controller=user&action=login')]")
            if login_link:
                log("APROBADO: Enlace de login encontrado en el header")
                pruebas_pasadas += 1
            else:
                log("NO APROBADO: Enlace de login no encontrado")
        except Exception as e:
            log(f"NO APROBADO: Error verificando enlace de login: {e}")
            screenshot_on_error(driver, "error_login_link")

        # ----- RESUMEN FINAL -----
        log("\n" + "="*60)
        log("RESUMEN DE RESULTADOS")
        log("="*60)
        log(f"Pruebas ejecutadas: {pruebas_totales}")
        log(f"Pruebas aprobadas: {pruebas_pasadas}")
        log(f"Pruebas fallidas: {pruebas_totales - pruebas_pasadas}")
        
        porcentaje = (pruebas_pasadas / pruebas_totales * 100) if pruebas_totales > 0 else 0
        log(f"Porcentaje de exito: {porcentaje:.2f}%")
        
        if pruebas_pasadas == pruebas_totales:
            log("\n*** RESULTADO FINAL: APROBADO ***")
            log("Todas las pruebas pasaron exitosamente")
        elif porcentaje >= 70:
            log("\n*** RESULTADO FINAL: APROBADO CON OBSERVACIONES ***")
            log(f"Se aprobaron {pruebas_pasadas} de {pruebas_totales} pruebas")
        else:
            log("\n*** RESULTADO FINAL: NO APROBADO ***")
            log(f"Solo {pruebas_pasadas} de {pruebas_totales} pruebas pasaron")
            
        # Tomar captura final
        screenshot_on_error(driver, "captura_final")

    except Exception as e:
        log(f"\nERROR CRITICO: {e}")
        if driver:
            screenshot_on_error(driver, "error_critico")
        log("\n*** RESULTADO FINAL: NO APROBADO (ERROR CRITICO) ***")
        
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