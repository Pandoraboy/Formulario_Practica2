/**
 * API Configuration
 * Configuración centralizada para llamadas a la API del backend
 * Compatible con jQuery AJAX
 */

// ============================================
// API Base URL Configuration
// ============================================
const API_CONFIG = {
    BASE_URL: 'http://localhost:8080/formulario_1/backend/routes',
    
    // Endpoints de entidades principales
    ENDPOINTS: {
        PERSONA: '/persona.php',
        POSTULACION: '/postulacion.php',
        DOCUMENTO: '/documento.php',
        REGION: '/region.php',
        PROVINCIA: '/provincia.php',
        COMUNA: '/comuna.php',
        NIVEL_EDUCACIONAL: '/nivelEducacional.php',
        PROFESION: '/profesion.php',
        CATEGORIA_DOCUMENTO: '/categoriaDocumento.php',
        DATA: '/data.php'
    },
    
    // Acciones para DataController
    DATA_ACTIONS: {
        REGIONES: 'regiones',
        PROVINCIAS: 'provincias',
        COMUNAS: 'comunas',
        NIVELES: 'niveles',
        PROFESIONES: 'profesiones',
        CATEGORIAS: 'categorias'
    },
    
    // Configuración por defecto para AJAX
    AJAX_DEFAULT_OPTIONS: {
        dataType: 'json',
        contentType: 'application/json',
        cache: false,
        timeout: 10000
    }
};

// ============================================
// API Helper Functions
// ============================================

/**
 * GET Request
 * Realiza una solicitud GET a la API
 * 
 * @param {string} endpoint - Ruta del endpoint (ej: '/persona')
 * @param {object} params - Parámetros de query string
 * @param {function} onSuccess - Callback si la solicitud es exitosa
 * @param {function} onError - Callback si hay error
 */
function apiGet(endpoint, params = {}, onSuccess, onError) {
    const url = API_CONFIG.BASE_URL + endpoint;
    
    $.ajax({
        url: url,
        type: 'GET',
        data: params,
        ...API_CONFIG.AJAX_DEFAULT_OPTIONS,
        success: function(response) {
            console.log('✓ GET ' + endpoint, response);
            if (onSuccess) onSuccess(response);
        },
        error: function(xhr, status, error) {
            console.error('✗ GET ' + endpoint, status, error);
            if (onError) onError(xhr.responseJSON || { message: error });
        }
    });
}

/**
 * POST Request
 * Realiza una solicitud POST a la API
 * 
 * @param {string} endpoint - Ruta del endpoint
 * @param {object} data - Datos a enviar
 * @param {function} onSuccess - Callback de éxito
 * @param {function} onError - Callback de error
 */
function apiPost(endpoint, data = {}, onSuccess, onError) {
    const url = API_CONFIG.BASE_URL + endpoint;
    
    $.ajax({
        url: url,
        type: 'POST',
        data: JSON.stringify(data),
        ...API_CONFIG.AJAX_DEFAULT_OPTIONS,
        success: function(response) {
            console.log('✓ POST ' + endpoint, response);
            if (onSuccess) onSuccess(response);
        },
        error: function(xhr, status, error) {
            console.error('✗ POST ' + endpoint, status, error);
            if (onError) onError(xhr.responseJSON || { message: error });
        }
    });
}

/**
 * PUT Request
 * Realiza una solicitud PUT a la API
 * 
 * @param {string} endpoint - Ruta del endpoint
 * @param {object} data - Datos a actualizar
 * @param {function} onSuccess - Callback de éxito
 * @param {function} onError - Callback de error
 */
function apiPut(endpoint, data = {}, onSuccess, onError) {
    const url = API_CONFIG.BASE_URL + endpoint;
    
    $.ajax({
        url: url,
        type: 'PUT',
        data: JSON.stringify(data),
        ...API_CONFIG.AJAX_DEFAULT_OPTIONS,
        success: function(response) {
            console.log('✓ PUT ' + endpoint, response);
            if (onSuccess) onSuccess(response);
        },
        error: function(xhr, status, error) {
            console.error('✗ PUT ' + endpoint, status, error);
            if (onError) onError(xhr.responseJSON || { message: error });
        }
    });
}

/**
 * DELETE Request
 * Realiza una solicitud DELETE a la API
 * 
 * @param {string} endpoint - Ruta del endpoint
 * @param {function} onSuccess - Callback de éxito
 * @param {function} onError - Callback de error
 */
function apiDelete(endpoint, onSuccess, onError) {
    const url = API_CONFIG.BASE_URL + endpoint;
    
    $.ajax({
        url: url,
        type: 'DELETE',
        ...API_CONFIG.AJAX_DEFAULT_OPTIONS,
        success: function(response) {
            console.log('✓ DELETE ' + endpoint, response);
            if (onSuccess) onSuccess(response);
        },
        error: function(xhr, status, error) {
            console.error('✗ DELETE ' + endpoint, status, error);
            if (onError) onError(xhr.responseJSON || { message: error });
        }
    });
}

// ============================================
// Data Controller Helpers
// These are convenience functions for common data operations
// ============================================

/**
 * Load Regiones
 * Carga lista de regiones en un selector
 */
function loadRegiones(selectorId, onComplete) {
    apiGet(API_CONFIG.ENDPOINTS.DATA, 
        { action: API_CONFIG.DATA_ACTIONS.REGIONES },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione región --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(region => {
                    $select.append(`<option value="${region.regionid}">${region.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading regiones:', error);
            if (onComplete) onComplete(null);
        }
    );
}

/**
 * Load Provincias
 * Carga provincias de una región
 */
function loadProvincias(regionid, selectorId, onComplete) {
    if (!regionid) {
        $(`#${selectorId}`).empty().append('<option value="">-- Seleccione provincia --</option>');
        return;
    }
    
    apiGet(API_CONFIG.ENDPOINTS.DATA,
        { action: API_CONFIG.DATA_ACTIONS.PROVINCIAS, regionid: regionid },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione provincia --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(provincia => {
                    $select.append(`<option value="${provincia.provinciaid}">${provincia.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading provincias:', error);
            if (onComplete) onComplete(null);
        }
    );
}

/**
 * Load Comunas
 * Carga comunas de una provincia
 */
function loadComunas(provinciaid, selectorId, onComplete) {
    if (!provinciaid) {
        $(`#${selectorId}`).empty().append('<option value="">-- Seleccione comuna --</option>');
        return;
    }
    
    apiGet(API_CONFIG.ENDPOINTS.DATA,
        { action: API_CONFIG.DATA_ACTIONS.COMUNAS, provinciaid: provinciaid },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione comuna --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(comuna => {
                    $select.append(`<option value="${comuna.comunaid}">${comuna.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading comunas:', error);
            if (onComplete) onComplete(null);
        }
    );
}

/**
 * Load Niveles Educacionales
 */
function loadNiveles(selectorId, onComplete) {
    apiGet(API_CONFIG.ENDPOINTS.DATA,
        { action: API_CONFIG.DATA_ACTIONS.NIVELES },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione nivel --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(nivel => {
                    $select.append(`<option value="${nivel.nivel_eid}">${nivel.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading niveles:', error);
            if (onComplete) onComplete(null);
        }
    );
}

/**
 * Load Profesiones
 */
function loadProfesiones(selectorId, onComplete) {
    apiGet(API_CONFIG.ENDPOINTS.DATA,
        { action: API_CONFIG.DATA_ACTIONS.PROFESIONES },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione profesión --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(profesion => {
                    $select.append(`<option value="${profesion.profesionid}">${profesion.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading profesiones:', error);
            if (onComplete) onComplete(null);
        }
    );
}

/**
 * Load Categorias Documento
 */
function loadCategorias(selectorId, onComplete) {
    apiGet(API_CONFIG.ENDPOINTS.DATA,
        { action: API_CONFIG.DATA_ACTIONS.CATEGORIAS },
        function(response) {
            const $select = $('#' + selectorId);
            $select.empty();
            $select.append('<option value="">-- Seleccione categoría --</option>');
            
            if (response.data && response.data.length > 0) {
                response.data.forEach(categoria => {
                    $select.append(`<option value="${categoria.cat_id}">${categoria.nombre}</option>`);
                });
            }
            
            if (onComplete) onComplete(response);
        },
        function(error) {
            console.error('Error loading categorias:', error);
            if (onComplete) onComplete(null);
        }
    );
}

// ============================================
// Utility Functions
// ============================================

/**
 * Show Alert
 * Muestra alertas styled con Bootstrap
 */
function showAlert(message, type = 'info', parentSelector = '#alertContainer') {
    const alertHTML = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    $(parentSelector).html(alertHTML);
}

/**
 * Handle API Error
 * Processa errores de API de forma consistente
 */
function handleApiError(error, context = 'API Request') {
    const message = error.message || error.responseText || 'Error desconocido';
    console.error(`[${context}] ${message}`);
    showAlert(`Error: ${message}`, 'danger');
}
