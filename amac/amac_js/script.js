// DOM Content Loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeCounters();
    initializeCountdown();
    initializeForms();
    initializeLiveActivity();
    initializeScrollAnimations();
    initializeParallax();
});

// Counter Animation
function initializeCounters() {
    const counterElement = document.querySelector('.counter-number');
    if (counterElement) {
        // animateCounter(counterElement, 0, 27000, 3000);
        animateCounter(counterElement, 0, 2000000, 3000);
    }
}

function animateCounter(element, start, end, duration) {
    const startTime = performance.now();
    const range = end - start;
    
    function updateCounter(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function for smooth animation
        const easeOutQuart = 1 - Math.pow(1 - progress, 4);
        const current = Math.floor(start + (range * easeOutQuart));
        
        element.textContent = formatNumber(current);
        
        if (progress < 1) {
            requestAnimationFrame(updateCounter);
        }
    }
    
    requestAnimationFrame(updateCounter);
}

// function formatNumber(num) {
//     if (num >= 1000000) {
//         return (num / 1000000).toFixed(1) + 'M+';
//     } else if (num >= 1000) {
//         return (num / 1000).toFixed(0) + 'K+';
//     }
//     return num.toString();
// }

function formatNumber(num) {
    if (num >= 1000000) {
        // Remove unnecessary ".0"
        let val = (num / 1000000).toFixed(1);
        if (val.endsWith('.0')) {
            val = val.slice(0, -2); 
        }
        return val + 'M+';
    } else if (num >= 1000) {
        return (num / 1000).toFixed(0) + 'K+';
    }
    return num.toString();
}
 
// Countdown Timer
function initializeCountdown() {
    const countdownElement = document.getElementById('countdown');
    if (!countdownElement) return;
    
    // Set target time (24 hours from now)
    // const targetTime = new Date().getTime() + (24 * 60 * 60 * 1000);
    let targetTime = localStorage.getItem('countdownTargetTime');
    
     // If not set, create a new target time and store it
    if (!targetTime) {
        targetTime = new Date().getTime() + (24 * 60 * 60 * 1000); // 24 hours from now
        localStorage.setItem('countdownTargetTime', targetTime);
    } else {
        targetTime = parseInt(targetTime);
    }
    
    function updateCountdown() {
        const now = new Date().getTime();
        const timeLeft = targetTime - now;
        
        if (timeLeft > 0) {
            const hours = Math.floor(timeLeft / (1000 * 60 * 60));
            const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);
            
            const timeUnits = countdownElement.querySelectorAll('.time-unit .number');
            if (timeUnits.length >= 3) {
                timeUnits[0].textContent = hours.toString().padStart(2, '0');
                timeUnits[1].textContent = minutes.toString().padStart(2, '0');
                timeUnits[2].textContent = seconds.toString().padStart(2, '0');
            }
        } else {
            // Optional: reset or clear countdown if expired
            localStorage.removeItem('countdownTargetTime');
        }
    }
    
    updateCountdown();
    setInterval(updateCountdown, 1000);
}

// Form Handling
function initializeForms() {
    const heroForm = document.getElementById('hero-form');
    const bottomForm = document.getElementById('bottom-form');
    
    if (heroForm) {
        
         setupFormValidation(heroForm);
        setupFormProgress(heroForm);
    }
    
    if (bottomForm) {
         setupFormValidation(bottomForm);
    }
}

function setupFormValidation(form) {
    
    const inputs = form.querySelectorAll('input[required]');
    
    inputs.forEach(input => {
        // Real-time validation
        input.addEventListener('input', function() {
            validateField(this);
            updateFormProgress(form);
        });
        
        input.addEventListener('blur', function() {
            validateField(this);
        });
        
        // Floating label animation
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            if (!this.value) {
                this.parentElement.classList.remove('focused');
            }
        });
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        let isValid = true;
        inputs.forEach(input => {
            if (!validateField(input)) {
                isValid = false;
            }
        });
        
        // if (isValid) {
        //     submitForm(form);
        // }
    });
}

function validateField(input) {
    const value = input.value.trim();
    const type = input.type;
    let isValid = true;
    
    // Remove existing error states
    input.classList.remove('error');
    
    // Required field check
    if (!value) {
        isValid = false;
    }
    
    // Email validation
    if (type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
        }
    }
    
    // Phone validation
    if (type === 'tel' && value) {
        const phoneRegex = /^[\d\s\-\(\)\+]{10,}$/;
        if (!phoneRegex.test(value)) {
            isValid = false;
        }
    }
    
    // Update field state
    if (isValid && value) {
        input.classList.add('valid');
        input.classList.remove('error');
    } else if (!isValid && value) {
        input.classList.add('error');
        input.classList.remove('valid');
    } else {
        input.classList.remove('valid', 'error');
    }
    
    return isValid;
}

function setupFormProgress(form) {
    const progressFill = form.querySelector('.progress-fill');
    const progressText = form.querySelector('.progress-text');
    
    if (!progressFill || !progressText) return;
    
    function updateProgress() {
        const inputs = form.querySelectorAll('input[required]');
        const validInputs = form.querySelectorAll('input.valid');
        const progress = (validInputs.length / inputs.length) * 100;
        
        progressFill.style.width = progress + '%';
        progressText.textContent = Math.round(progress) + '% Complete';
        
        // Change color based on progress
        if (progress === 100) {
            progressFill.style.background = 'linear-gradient(45deg, #28a745, #20c997)';
        } else {
            progressFill.style.background = 'var(--gradient-red)';
        }
    }
    
    // Update progress on input
    const inputs = form.querySelectorAll('input[required]');
    inputs.forEach(input => {
        input.addEventListener('input', updateProgress);
    });
}

function updateFormProgress(form) {
    const progressFill = form.querySelector('.progress-fill');
    const progressText = form.querySelector('.progress-text');
    
    if (!progressFill || !progressText) return;
    
    const inputs = form.querySelectorAll('input[required]');
    const validInputs = form.querySelectorAll('input.valid');
    const progress = (validInputs.length / inputs.length) * 100;
    
    progressFill.style.width = progress + '%';
    progressText.textContent = Math.round(progress) + '% Complete';
}

function submitForm(form) {

    const submitButton = form.querySelector('.cta-button');
    const originalText = submitButton.querySelector('.button-text').textContent;
    
    // Show loading state
    submitButton.disabled = true;
    submitButton.querySelector('.button-text').textContent = 'Processing...';
    submitButton.querySelector('.button-arrow').style.display = 'none';
    
    
    
    // Simulate form submission
    setTimeout(() => {
        // Show success state
        submitButton.querySelector('.button-text').textContent = 'Success!';
        submitButton.style.background = 'linear-gradient(45deg, #28a745, #20c997)';
        
        // Show success message
        showSuccessMessage(form);
        
        // Reset after delay
        setTimeout(() => {
            submitButton.disabled = false;
            submitButton.querySelector('.button-text').textContent = originalText;
            submitButton.querySelector('.button-arrow').style.display = 'inline';
            submitButton.style.background = 'var(--gradient-red)';
        }, 3000);
        
    }, 2000);
}


function showSuccessMessage(form) {
    const successDiv = document.createElement('div');
    successDiv.className = 'success-message';
    successDiv.innerHTML = `
        <div class="success-content">
            <i class="fas fa-check-circle"></i>
            <h3>Welcome to AMAC!</h3>
            <p>Your free membership is being processed. Check your email for confirmation.</p>
        </div>
    `;
    
    // Add styles
    successDiv.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        z-index: 10000;
        text-align: center;
        animation: fadeInUp 0.5s ease;
    `;
    
    document.body.appendChild(successDiv);
    
    // Remove after delay
    setTimeout(() => {
        successDiv.remove();
    }, 4000);
}


function showFailerMessage(form,message) {
    const successDiv = document.createElement('div');
    successDiv.className = 'success-message';
    successDiv.innerHTML = `
        <div class="success-content">
            <i class="fas fa-check-circle"></i>
            <h3>Ops!</h3>
<p>${message}</p>
</div>
    `;
    
    // Add styles
    successDiv.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        z-index: 10000;
        text-align: center;
        animation: fadeInUp 0.5s ease;
    `;
    
    document.body.appendChild(successDiv);
    
    // Remove after delay
    setTimeout(() => {
        successDiv.remove();
    }, 4000);
}


// Live Activity Feed
// function initializeLiveActivity() {
//     const memberElement = document.getElementById('live-member');
//     if (!memberElement) return;
    
//     const names = [
//         'Robert from Texas', 'Mary from Florida', 'John from Ohio', 
//         'Patricia from Arizona', 'Michael from Georgia', 'Linda from North Carolina',
//         'William from Michigan', 'Barbara from Tennessee', 'David from Indiana',
//         'Elizabeth from Missouri', 'Richard from Wisconsin', 'Susan from Alabama'
//     ];
    
//     function updateActivity() {
//         const randomName = names[Math.floor(Math.random() * names.length)];
//         memberElement.textContent = randomName;
        
//         // Add animation
//         memberElement.style.animation = 'none';
//         setTimeout(() => {
//             memberElement.style.animation = 'fadeInUp 0.5s ease';
//         }, 10);
//     }
    
//     // Update every 8-15 seconds
//     setInterval(updateActivity, Math.random() * 7000 + 8000);
// }

function initializeLiveActivity() {
    const memberElement = document.getElementById('live-member');
    const timeElement = document.querySelector('.activity-time');
    if (!memberElement || !timeElement) return;

    function updateActivity() {
        
        fetch('amac_get_latest_user.php')
            .then(response => response.json())
            .then(data => {
                if (data && data.name && data.state) {
                    memberElement.textContent = `${data.name} from ${data.state}`;

                    // Calculate time ago
                    const minutesAgo = Math.max(1, Math.floor(data.time / 60));
                    timeElement.textContent = `${minutesAgo} minute${minutesAgo > 1 ? 's' : ''} ago`;

                    // Animation
                    memberElement.style.animation = 'none';
                    setTimeout(() => {
                        memberElement.style.animation = 'fadeInUp 0.5s ease';
                    }, 10);
                }
            });
    }

    // First run
    updateActivity();

    // Every 15 seconds
    setInterval(updateActivity, 10000);
}



// Scroll Animations
function initializeScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
                
                // Trigger counter animations for stats
                if (entry.target.classList.contains('stat-item')) {
                    animateStatNumber(entry.target);
                }
            }
        });
    }, observerOptions);
    
    // Observe elements
    const animateElements = document.querySelectorAll('.stat-item, .benefit-item, .testimonial-card');
    animateElements.forEach(el => {
        el.classList.add('scroll-animate');
        observer.observe(el);
    });
}

function animateStatNumber(statItem) {
    const numberElement = statItem.querySelector('.stat-number');
    if (!numberElement || numberElement.dataset.animated) return;
    
    const finalText = numberElement.textContent;
    const hasPlus = finalText.includes('+');
    const hasM = finalText.includes('M');
    
    let targetNumber;
    if (hasM) {
        targetNumber = parseFloat(finalText) * 1000000;
    } else {
        targetNumber = parseInt(finalText);
    }
    
    numberElement.dataset.animated = 'true';
    animateCounter(numberElement, 0, targetNumber, 2000);
}

// Parallax Effect
function initializeParallax() {
    const hero = document.querySelector('.hero');
    if (!hero) return;
    
    window.addEventListener('scroll', () => {
        const scrolled = window.pageYOffset;
        const rate = scrolled * -0.5;
        hero.style.transform = `translateY(${rate}px)`;
    });
}

// Urgency Features
// function updateSpotsRemaining() {
//     const spotsElement = document.querySelector('.spots-remaining');
//     if (!spotsElement) return;
    
//     // Simulate decreasing spots
//     let spots = parseInt(spotsElement.textContent);
    
//     setInterval(() => {
//         if (spots > 50 && Math.random() < 0.3) {
//             spots -= Math.floor(Math.random() * 3) + 1;
//             spotsElement.textContent = spots;
            
//             // Add flash animation
//             spotsElement.style.animation = 'none';
//             setTimeout(() => {
//                 spotsElement.style.animation = 'pulse-glow 0.5s ease';
//             }, 10);
//         }
//     }, 30000); // Every 30 seconds
// }

// // Initialize urgency features
// setTimeout(updateSpotsRemaining, 5000);

// Phone number formatting
document.addEventListener('input', function(e) {
    if (e.target.type === 'tel') {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length >= 6) {
            value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
        } else if (value.length >= 3) {
            value = value.replace(/(\d{3})(\d{0,3})/, '($1) $2');
        }
        e.target.value = value;
    }
});

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Add loading animation to page
window.addEventListener('load', function() {
    document.body.classList.add('loaded');
    
    // Trigger entrance animations
    setTimeout(() => {
        const heroElements = document.querySelectorAll('.hero-title, .hero-subtitle, .hero-description');
        heroElements.forEach((el, index) => {
            setTimeout(() => {
                el.style.animation = `fadeInUp 1s ease-out both`;
            }, index * 200);
        });
    }, 500);
});






/////////////////////////
