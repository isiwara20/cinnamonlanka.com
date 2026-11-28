/**
 * Cinnamon Lanka - Lightweight Seasonal Effects Engine
 * Renders non-intrusive holiday & seasonal animations (Christmas snow, New Year confetti, Cinnamon leaves, etc.)
 * Fully responsive on mobile & desktop, pointer-events none, 60fps canvas particle system.
 */
(function() {
    window.SeasonalEffects = {
        canvas: null,
        ctx: null,
        particles: [],
        animId: null,
        theme: 'none',
        density: 35,
        isActive: false,

        init: function(theme, intensity) {
            if (!theme || theme === 'none') {
                this.stop();
                return;
            }
            this.theme = theme;
            var isMobile = window.innerWidth <= 768;
            
            // Set particle counts based on intensity and screen size
            var densityMap = {
                'light': isMobile ? 12 : 22,
                'medium': isMobile ? 20 : 42,
                'high': isMobile ? 32 : 65
            };
            this.density = densityMap[intensity] || (isMobile ? 20 : 40);

            this.setupCanvas();
            this.createParticles();
            if (!this.isActive) {
                this.isActive = true;
                this.loop();
            }
        },

        setupCanvas: function() {
            var existing = document.getElementById('clSeasonalCanvas');
            if (existing) {
                this.canvas = existing;
            } else {
                this.canvas = document.createElement('canvas');
                this.canvas.id = 'clSeasonalCanvas';
                this.canvas.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;pointer-events:none;z-index:999990;overflow:hidden;';
                document.body.appendChild(this.canvas);
            }
            this.ctx = this.canvas.getContext('2d');
            this.resize();

            window.removeEventListener('resize', this.onResizeBound);
            this.onResizeBound = this.resize.bind(this);
            window.addEventListener('resize', this.onResizeBound, { passive: true });
        },

        resize: function() {
            if (!this.canvas) return;
            this.width = window.innerWidth;
            this.height = window.innerHeight;
            this.canvas.width = this.width;
            this.canvas.height = this.height;
        },

        createParticles: function() {
            this.particles = [];
            for (var i = 0; i < this.density; i++) {
                this.particles.push(this.spawnParticle(true));
            }
        },

        spawnParticle: function(randomY) {
            var w = this.width || window.innerWidth;
            var h = this.height || window.innerHeight;

            var p = {
                x: Math.random() * w,
                y: randomY ? Math.random() * h : -20,
                size: Math.random() * 3 + 2,
                speedY: Math.random() * 1.5 + 0.8,
                speedX: (Math.random() - 0.5) * 1.2,
                opacity: Math.random() * 0.6 + 0.35,
                angle: Math.random() * Math.PI * 2,
                spin: (Math.random() - 0.5) * 0.05,
                color: '#fff',
                type: 'dot'
            };

            switch(this.theme) {
                case 'christmas':
                    // Snowflakes and occasional festive sparkle
                    var r = Math.random();
                    if (r > 0.85) {
                        p.type = 'bell';
                        p.size = Math.random() * 12 + 10;
                        p.speedY = Math.random() * 1.2 + 0.6;
                    } else {
                        p.type = 'snowflake';
                        p.size = Math.random() * 4 + 2;
                        p.speedY = Math.random() * 1.4 + 0.6;
                    }
                    break;

                case 'new_year':
                    // Festive confetti in Gold, Ruby, Ivory, and Emerald
                    var colors = ['#D4AF37', '#B37812', '#EF4444', '#10B981', '#FAF5EE', '#F59E0B'];
                    p.color = colors[Math.floor(Math.random() * colors.length)];
                    p.type = 'confetti';
                    p.size = Math.random() * 6 + 4;
                    p.speedY = Math.random() * 1.8 + 1.0;
                    p.spin = (Math.random() - 0.5) * 0.1;
                    break;

                case 'cinnamon_harvest':
                    // Handcrafted Ceylon Cinnamon leaves and bark specks
                    var cColors = ['#B37812', '#8C5B09', '#C27D38', '#D49B5B', '#6E3C1B'];
                    p.color = cColors[Math.floor(Math.random() * cColors.length)];
                    p.type = 'leaf';
                    p.size = Math.random() * 10 + 7;
                    p.speedY = Math.random() * 1.3 + 0.7;
                    p.speedX = (Math.random() - 0.5) * 1.6;
                    p.spin = (Math.random() - 0.5) * 0.04;
                    break;

                case 'golden_glow':
                    // Luxury warm gold shimmer & stars
                    p.color = Math.random() > 0.5 ? '#D4AF37' : '#F6E05E';
                    p.type = 'sparkle';
                    p.size = Math.random() * 3.5 + 2;
                    p.speedY = Math.random() * 0.8 + 0.4;
                    p.pulse = Math.random() * 0.05 + 0.02;
                    break;

                case 'vesak':
                    // Gentle glowing floating lanterns and petals
                    p.type = Math.random() > 0.6 ? 'lantern' : 'petal';
                    p.color = p.type === 'lantern' ? '#F59E0B' : '#F472B6';
                    p.size = p.type === 'lantern' ? Math.random() * 14 + 10 : Math.random() * 6 + 4;
                    p.speedY = -(Math.random() * 0.9 + 0.4); // float upward
                    p.speedX = Math.sin(Math.random() * 2) * 0.6;
                    if (!randomY) p.y = h + 20;
                    break;

                case 'diwali':
                    // Diya sparks and warmth
                    var dColors = ['#F59E0B', '#EF4444', '#D4AF37', '#FB923C'];
                    p.color = dColors[Math.floor(Math.random() * dColors.length)];
                    p.type = 'sparkle';
                    p.size = Math.random() * 4 + 2;
                    p.speedY = -(Math.random() * 1.0 + 0.5); // rise upwards
                    if (!randomY) p.y = h + 15;
                    break;
            }

            return p;
        },

        loop: function() {
            if (!this.isActive || !this.ctx) return;
            var ctx = this.ctx;
            var w = this.width;
            var h = this.height;

            ctx.clearRect(0, 0, w, h);

            for (var i = 0; i < this.particles.length; i++) {
                var p = this.particles[i];

                p.x += p.speedX;
                p.y += p.speedY;
                p.angle += p.spin;

                // Reset particle bounds
                if (p.speedY > 0 && p.y > h + 20) {
                    this.particles[i] = this.spawnParticle(false);
                } else if (p.speedY < 0 && p.y < -25) {
                    this.particles[i] = this.spawnParticle(false);
                }
                if (p.x < -20) p.x = w + 20;
                if (p.x > w + 20) p.x = -20;

                ctx.save();
                ctx.globalAlpha = p.opacity;

                if (p.type === 'snowflake') {
                    ctx.fillStyle = '#FFFFFF';
                    ctx.shadowColor = 'rgba(255,255,255,0.8)';
                    ctx.shadowBlur = 4;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
                    ctx.fill();
                } else if (p.type === 'bell') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.font = Math.round(p.size) + 'px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText('🔔', 0, 0);
                } else if (p.type === 'confetti') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.size / 2, -p.size / 3, p.size, p.size / 1.5);
                } else if (p.type === 'leaf') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillStyle = p.color;
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.size, p.size * 0.45, Math.PI / 4, 0, Math.PI * 2);
                    ctx.fill();
                } else if (p.type === 'sparkle') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillStyle = p.color;
                    ctx.shadowColor = p.color;
                    ctx.shadowBlur = 6;
                    ctx.beginPath();
                    ctx.arc(0, 0, p.size, 0, Math.PI * 2);
                    ctx.fill();
                } else if (p.type === 'lantern') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle * 0.3);
                    ctx.font = Math.round(p.size) + 'px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText('🏮', 0, 0);
                } else if (p.type === 'petal') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.angle);
                    ctx.fillStyle = p.color;
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.size, p.size * 0.6, 0, 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.restore();
            }

            this.animId = requestAnimationFrame(this.loop.bind(this));
        },

        stop: function() {
            this.isActive = false;
            if (this.animId) {
                cancelAnimationFrame(this.animId);
                this.animId = null;
            }
            if (this.canvas && this.canvas.parentNode) {
                this.canvas.parentNode.removeChild(this.canvas);
                this.canvas = null;
            }
            this.particles = [];
        }
    };
})();
