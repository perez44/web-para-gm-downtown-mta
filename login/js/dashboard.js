// Animaciones y funcionalidades adicionales para el dashboard

// Esperar a que el DOM esté cargado
document.addEventListener('DOMContentLoaded', function() {
    initAnimations();
    initCardHovers();
    initFormValidation();
});

// Inicializar animaciones
function initAnimations() {
    // Animar números al cargar
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach(element => {
        const text = element.textContent;
        if (text.includes('$')) {
            animateNumber(element, text);
        }
    });

    // Scroll animations
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
                observer.unobserve(entry.target);
            }
        });
    });

    document.querySelectorAll('.stat-card, .character-card, .character-item').forEach(el => {
        observer.observe(el);
    });
}

// Animar números
function animateNumber(element, finalText) {
    const number = parseInt(finalText.replace(/[^0-9]/g, ''));
    const duration = 1500;
    const startTime = Date.now();
    
    const animate = () => {
        const elapsed = Date.now() - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const currentNumber = Math.floor(progress * number);
        
        element.textContent = '$' + currentNumber.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(animate);
        } else {
            element.textContent = finalText;
        }
    };
    
    animate();
}

// Efectos hover en tarjetas
function initCardHovers() {
    const cards = document.querySelectorAll('.stat-card, .character-card, .character-item');
    
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

// Validación de formularios
function initFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('.form-control[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = 'var(--danger)';
                    input.style.boxShadow = '0 0 10px rgba(231, 76, 60, 0.3)';
                    isValid = false;
                } else {
                    input.style.borderColor = '';
                    input.style.boxShadow = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
            }
        });
    });
}

// Función para copiar al portapapeles
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copiado al portapapeles!', 'success');
    }).catch(() => {
        showNotification('Error al copiar', 'danger');
    });
}

// Mostrar notificaciones flotantes
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        min-width: 300px;
        z-index: 9999;
        animation: slideIn 0.3s ease;
    `;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> 
        ${message}
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Dark mode toggle (opcional)
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}

// Cargar preferencia de dark mode
window.addEventListener('load', () => {
    if (localStorage.getItem('darkMode') === 'true') {
        document.body.classList.add('dark-mode');
    }
});

// Actualizar información en tiempo real (opcional)
function autoRefreshStats(interval = 30000) {
    setInterval(() => {
        // Puedes agregar una llamada AJAX aquí para actualizar los datos
        console.log('Actualizando estadísticas...');
    }, interval);
}

// Exportar datos a CSV (opcional)
function exportCharacterData(characterName) {
    const rows = [];
    rows.push(['Estadísticas de ' + characterName]);
    rows.push(['Nombre', characterName]);
    rows.push(['Generado', new Date().toLocaleString()]);
    
    let csvContent = rows.map(row => row.join(',')).join('\n');
    const element = document.createElement('a');
    element.setAttribute('href', 'data:text/csv;charset=utf-8,' + encodeURIComponent(csvContent));
    element.setAttribute('download', characterName + '_stats.csv');
    element.style.display = 'none';
    document.body.appendChild(element);
    element.click();
    document.body.removeChild(element);
}
