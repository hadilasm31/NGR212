// Menu mobile
const hamburger = document.querySelector('.hamburger');
const navMenu = document.querySelector('.nav-menu');

if (hamburger) {
    hamburger.addEventListener('click', () => {
        hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
    });
}

// Fermer le menu mobile quand on clique sur un lien
document.querySelectorAll('.nav-menu a').forEach(link => {
    link.addEventListener('click', () => {
        hamburger.classList.remove('active');
        navMenu.classList.remove('active');
    });
});

// Smooth scroll pour les ancres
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

// Gestion améliorée de la vidéo pour mobile et desktop
const video = document.querySelector('.hero-video video');
const videoControl = document.querySelector('.video-control');

if (video && videoControl) {
    // Détection mobile améliorée
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.innerWidth <= 768;
    
    // Fonction pour gérer la lecture vidéo
    function handleVideoPlayback() {
        // Configuration pour mobile
        video.muted = true;
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('webkit-playsinline', '');
        
        // Tentative de lecture automatique
        const playPromise = video.play();
        
        if (playPromise !== undefined) {
            playPromise.then(() => {
                console.log('Vidéo en lecture');
                videoControl.innerHTML = '<i class="fas fa-pause"></i>';
            }).catch(error => {
                console.log('Autoplay bloqué, utilisation du contrôle manuel:', error);
                videoControl.innerHTML = '<i class="fas fa-play"></i>';
                videoControl.style.opacity = '1';
            });
        }
    }

    // Initialiser la lecture vidéo
    handleVideoPlayback();

    // Gestionnaire d'événement pour le contrôle vidéo
    videoControl.addEventListener('click', () => {
        if (video.paused) {
            const playPromise = video.play();
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    videoControl.innerHTML = '<i class="fas fa-pause"></i>';
                }).catch(error => {
                    console.log('Erreur de lecture:', error);
                });
            }
        } else {
            video.pause();
            videoControl.innerHTML = '<i class="fas fa-play"></i>';
        }
    });

    // Gestionnaire d'événement pour la fin de la vidéo
    video.addEventListener('ended', () => {
        videoControl.innerHTML = '<i class="fas fa-play"></i>';
    });

    // Gestionnaire pour le redimensionnement de la fenêtre
    window.addEventListener('resize', () => {
        const newIsMobile = window.innerWidth <= 768;
        if (newIsMobile) {
            videoControl.style.opacity = '1';
        }
    });

    // Toujours afficher le contrôle sur mobile
    if (isMobile) {
        videoControl.style.opacity = '1';
    } else {
        // Sur desktop, afficher au survol
        document.querySelector('.hero').addEventListener('mouseenter', () => {
            videoControl.style.opacity = '1';
        });
        document.querySelector('.hero').addEventListener('mouseleave', () => {
            if (!video.paused) {
                videoControl.style.opacity = '0';
            }
        });
    }
}

// Fallback pour les appareils qui ne supportent pas la vidéo
if (video) {
    video.addEventListener('error', () => {
        console.log('Erreur de chargement vidéo, utilisation du fallback image');
        const fallbackImg = document.querySelector('.video-fallback');
        if (fallbackImg) {
            fallbackImg.style.display = 'block';
        }
        if (videoControl) {
            videoControl.style.display = 'none';
        }
    });
}

// Animation des compteurs de statistiques
const statNumbers = document.querySelectorAll('.stat-number');
const statsSection = document.querySelector('.stats');

function animateStats() {
    statNumbers.forEach(stat => {
        const target = parseInt(stat.getAttribute('data-target'));
        const increment = target / 50;
        let current = 0;

        const updateCount = () => {
            if (current < target) {
                current += increment;
                stat.textContent = Math.ceil(current);
                requestAnimationFrame(updateCount);
            } else {
                stat.textContent = target;
            }
        };

        updateCount();
    });
}

// Observer pour lancer l'animation quand la section est visible
const statsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateStats();
            statsObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

if (statsSection) {
    statsObserver.observe(statsSection);
}

// Filtre de la galerie
const filterButtons = document.querySelectorAll('.filter-btn');
const galleryItems = document.querySelectorAll('.gallery-item');

filterButtons.forEach(button => {
    button.addEventListener('click', () => {
        filterButtons.forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');

        const filterValue = button.getAttribute('data-filter');

        galleryItems.forEach(item => {
            if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });
});

// Lightbox pour la galerie
const lightbox = document.querySelector('.lightbox');
const lightboxImg = document.querySelector('.lightbox-content');
const closeLightbox = document.querySelector('.close-lightbox');

galleryItems.forEach(item => {
    item.addEventListener('click', () => {
        const img = item.querySelector('img');
        lightboxImg.src = img.src;
        lightbox.classList.add('active');
        document.body.style.overflow = 'hidden';
    });
});

if (closeLightbox) {
    closeLightbox.addEventListener('click', () => {
        lightbox.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
}

if (lightbox) {
    lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) {
            lightbox.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    });
}

// Gestionnaire de formulaire d'adhésion
const adhesionForm = document.querySelector('#adhesion-form');
if (adhesionForm) {
    adhesionForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const formData = new FormData(adhesionForm);
        const data = Object.fromEntries(formData);
        
        // Ici, vous enverrez les données à Supabase
        console.log('Données du formulaire à envoyer à Supabase:', data);
        
        alert('Votre demande d\'adhésion a été envoyée avec succès ! Elle sera traitée dans les plus brefs délais.');
        adhesionForm.reset();
    });
}

// Animation au scroll
const animateOnScroll = () => {
    const elements = document.querySelectorAll('.card, .event-card, .timeline-item');
    
    elements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        const elementBottom = element.getBoundingClientRect().bottom;
        
        if (elementTop < window.innerHeight && elementBottom > 0) {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }
    });
};

window.addEventListener('scroll', animateOnScroll);
window.addEventListener('load', animateOnScroll);

// Prévenir le chargement de la vidéo sur les appareils à faible bande passante
if ('connection' in navigator) {
    const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    if (connection && (connection.effectiveType === 'slow-2g' || connection.effectiveType === '2g')) {
        const videoElement = document.querySelector('.hero-video video');
        if (videoElement) {
            videoElement.pause();
            videoElement.style.display = 'none';
            const fallbackImg = document.querySelector('.video-fallback');
            if (fallbackImg) {
                fallbackImg.style.display = 'block';
            }
            if (videoControl) {
                videoControl.style.display = 'none';
            }
        }
    }
}