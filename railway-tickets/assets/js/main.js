// ===== Header Scroll Effect =====
document.addEventListener('DOMContentLoaded', function() {
    const header = document.querySelector('.header');
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });
});

// ===== Mobile Menu Toggle =====
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
});

// ===== Swap Cities =====
document.addEventListener('DOMContentLoaded', function() {
    const swapBtn = document.querySelector('.swap-btn');
    const fromInput = document.querySelector('input[name="from"]');
    const toInput = document.querySelector('input[name="to"]');
    
    if (swapBtn && fromInput && toInput) {
        swapBtn.addEventListener('click', function() {
            const temp = fromInput.value;
            fromInput.value = toInput.value;
            toInput.value = temp;
        });
    }
});

// ===== Set Today's Date =====
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.querySelector('input[type="date"]');
    
    if (dateInput && !dateInput.value) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.value = today;
        dateInput.min = today;
    }
});

// ===== Toggle Search Form =====
function toggleSearchForm() {
    const form = document.getElementById('editSearchForm');
    if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
}

// ===== Reset Filters =====
function resetFilters() {
    const checkboxes = document.querySelectorAll('.filters-sidebar input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    
    const priceInputs = document.querySelectorAll('.price-inputs input');
    if (priceInputs.length >= 2) {
        priceInputs[0].value = '1000';
        priceInputs[1].value = '15000';
    }
}

// ===== Class Option Selection =====
document.addEventListener('DOMContentLoaded', function() {
    const classOptions = document.querySelectorAll('.class-option');
    
    classOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Remove selected class from siblings
            const siblings = this.parentElement.querySelectorAll('.class-option');
            siblings.forEach(sibling => {
                sibling.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            this.classList.add('selected');
        });
    });
});

// ===== Wagon Tabs =====
document.addEventListener('DOMContentLoaded', function() {
    const wagonTabs = document.querySelectorAll('.wagon-tab');
    
    wagonTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            wagonTabs.forEach(t => {
                t.classList.remove('active');
            });
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Here you would typically load the wagon scheme via AJAX
            const wagonNumber = this.dataset.wagon;
            console.log('Loading wagon ' + wagonNumber);
        });
    });
});

// ===== Seat Selection =====
document.addEventListener('DOMContentLoaded', function() {
    const seats = document.querySelectorAll('.seat.available');
    const selectedSeatDisplay = document.getElementById('selectedSeat');
    
    seats.forEach(seat => {
        seat.addEventListener('click', function() {
            if (this.classList.contains('occupied')) {
                return;
            }
            
            // Remove selected class from all seats
            seats.forEach(s => {
                s.classList.remove('selected');
            });
            
            // Add selected class to clicked seat
            this.classList.add('selected');
            
            // Update selected seat display
            if (selectedSeatDisplay) {
                selectedSeatDisplay.textContent = this.dataset.seat;
            }
            
            // Update total price (example calculation)
            updateTotalPrice();
        });
    });
});

// ===== Update Total Price =====
function updateTotalPrice() {
    const selectedSeat = document.querySelector('.seat.selected');
    const totalPriceElement = document.querySelector('.total-price');
    
    if (selectedSeat && totalPriceElement) {
        // Base price + service fee + insurance
        const basePrice = 2400;
        const serviceFee = 200;
        const insurance = 150;
        const total = basePrice + serviceFee + insurance;
        
        totalPriceElement.textContent = total.toLocaleString('ru-RU') + ' ₽';
    }
}

// ===== Form Validation =====
document.addEventListener('DOMContentLoaded', function() {
    const passengerForm = document.getElementById('passengerForm');
    
    if (passengerForm) {
        passengerForm.addEventListener('submit', function(e) {
            const selectedSeat = document.querySelector('.seat.selected');
            
            if (!selectedSeat) {
                e.preventDefault();
                alert('Пожалуйста, выберите место');
                return false;
            }
            
            // Additional validation can be added here
        });
    }
});

// ===== Smooth Scroll =====
document.addEventListener('DOMContentLoaded', function() {
    const smoothScrollLinks = document.querySelectorAll('a[href^="#"]');
    
    smoothScrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
});

// ===== Animate on Scroll =====
document.addEventListener('DOMContentLoaded', function() {
    const animateElements = document.querySelectorAll('.feature-card, .route-card, .train-type-card');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    animateElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });
});

// ===== Counter Animation =====
document.addEventListener('DOMContentLoaded', function() {
    const statNumbers = document.querySelectorAll('.stat-number');
    
    const observerOptions = {
        threshold: 0.5
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const target = entry.target;
                const text = target.textContent;
                const number = parseInt(text.replace(/\D/g, ''));
                const suffix = text.replace(/[\d\s]/g, '');
                
                animateCounter(target, 0, number, 2000, suffix);
                observer.unobserve(target);
            }
        });
    }, observerOptions);
    
    statNumbers.forEach(stat => {
        observer.observe(stat);
    });
});

function animateCounter(element, start, end, duration, suffix) {
    const range = end - start;
    const increment = end > start ? 1 : -1;
    const stepTime = Math.abs(Math.floor(duration / range));
    let current = start;
    
    const timer = setInterval(function() {
        current += increment * Math.ceil(range / (duration / 16));
        
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        
        let formattedNumber = current.toLocaleString('ru-RU');
        
        // Handle special cases
        if (suffix.includes('M')) {
            formattedNumber = (current / 1000000).toFixed(0) + 'M';
        } else if (suffix.includes('%')) {
            formattedNumber = current + '%';
        } else if (suffix.includes('/')) {
            formattedNumber = current + '/' + suffix.split('/')[1];
        } else {
            formattedNumber += suffix;
        }
        
        element.textContent = formattedNumber;
    }, 16);
}

// ===== Lazy Loading Images =====
document.addEventListener('DOMContentLoaded', function() {
    const lazyImages = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    lazyImages.forEach(img => {
        imageObserver.observe(img);
    });
});

// ===== Tooltip =====
function showTooltip(element, message) {
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = message;
    
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    tooltip.style.left = rect.left + rect.width / 2 - tooltip.offsetWidth / 2 + 'px';
    tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
    
    setTimeout(() => {
        tooltip.remove();
    }, 3000);
}

// ===== AJAX Search (Example) =====
function searchTrains(params) {
    return new Promise((resolve, reject) => {
        // Simulate API call
        setTimeout(() => {
            const mockData = [
                {
                    number: '702А',
                    type: 'sapsan',
                    departure: '06:30',
                    arrival: '10:20',
                    duration: '3ч 50м',
                    price: 2400
                },
                {
                    number: '754А',
                    type: 'sapsan',
                    departure: '09:40',
                    arrival: '13:30',
                    duration: '3ч 50м',
                    price: 2400
                }
            ];
            resolve(mockData);
        }, 500);
    });
}

// ===== Price Range Slider =====
document.addEventListener('DOMContentLoaded', function() {
    const priceInputs = document.querySelectorAll('.price-inputs input');
    
    if (priceInputs.length >= 2) {
        priceInputs.forEach(input => {
            input.addEventListener('change', function() {
                // Here you would typically filter results
                console.log('Price range changed:', priceInputs[0].value, '-', priceInputs[1].value);
            });
        });
    }
});

// ===== Checkbox Filters =====
document.addEventListener('DOMContentLoaded', function() {
    const filterCheckboxes = document.querySelectorAll('.filters-sidebar input[type="checkbox"]');
    
    filterCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            // Here you would typically filter results
            console.log('Filter changed:', this.checked);
        });
    });
});

// ===== Print Ticket =====
function printTicket() {
    window.print();
}

// ===== Share Ticket =====
function shareTicket() {
    if (navigator.share) {
        navigator.share({
            title: 'Мой билет на поезд',
            text: 'Посмотрите мой билет на поезд!',
            url: window.location.href
        });
    } else {
        // Fallback - copy to clipboard
        navigator.clipboard.writeText(window.location.href);
        alert('Ссылка скопирована в буфер обмена');
    }
}

// ===== Notification =====
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// ===== Loading State =====
function showLoading(element) {
    element.classList.add('loading');
    element.disabled = true;
}

function hideLoading(element) {
    element.classList.remove('loading');
    element.disabled = false;
}

// ===== Debounce Function =====
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===== Throttle Function =====
function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// ===== Local Storage Helper =====
const storage = {
    set: (key, value) => {
        localStorage.setItem(key, JSON.stringify(value));
    },
    get: (key) => {
        const item = localStorage.getItem(key);
        return item ? JSON.parse(item) : null;
    },
    remove: (key) => {
        localStorage.removeItem(key);
    }
};

// ===== Save Search History =====
function saveSearch(from, to, date) {
    const searches = storage.get('searchHistory') || [];
    searches.unshift({ from, to, date, timestamp: new Date().toISOString() });
    
    // Keep only last 5 searches
    if (searches.length > 5) {
        searches.pop();
    }
    
    storage.set('searchHistory', searches);
}

// ===== Get Search History =====
function getSearchHistory() {
    return storage.get('searchHistory') || [];
}

// ===== Clear Search History =====
function clearSearchHistory() {
    storage.remove('searchHistory');
}

// ===== Initialize Tooltips =====
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggers = document.querySelectorAll('[data-tooltip]');
    
    tooltipTriggers.forEach(trigger => {
        trigger.addEventListener('mouseenter', function() {
            const message = this.dataset.tooltip;
            showTooltip(this, message);
        });
    });
});

// ===== Keyboard Navigation =====
document.addEventListener('keydown', function(e) {
    // ESC to close modals/dropdowns
    if (e.key === 'Escape') {
        const editForm = document.getElementById('editSearchForm');
        if (editForm && editForm.style.display !== 'none') {
            editForm.style.display = 'none';
        }
    }
});

// ===== Service Worker Registration (for PWA) =====
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
            .then(registration => {
                console.log('SW registered:', registration);
            })
            .catch(error => {
                console.log('SW registration failed:', error);
            });
    });
}
