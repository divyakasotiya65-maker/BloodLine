/**
 * Lightweight, responsive ambient particle animation for BloodLine.
 * Respects prefers-reduced-motion and pauses when the browser tab is hidden.
 */
(function () {
    "use strict";

    var canvas = document.getElementById("bl-particles");
    if (!canvas || !canvas.getContext) return;

    var ctx = canvas.getContext("2d");
    if (!ctx) return;

    var reducedMotionQuery = window.matchMedia
        ? window.matchMedia("(prefers-reduced-motion: reduce)")
        : null;

    var width = 0;
    var height = 0;
    var dpr = 1;
    var particles = [];
    var rafId = null;
    var resizeTimer = null;

    var PALETTE = [
        { r: 229, g: 9, b: 34 },   // BloodLine Crimson
        { r: 255, g: 92, b: 114 }, // Soft Rose
        { r: 100, g: 116, b: 139 } // Subtle Cool Slate
    ];

    function getTargetCount(w) {
        if (w < 600) return 16;
        if (w < 1024) return 24;
        return 34;
    }

    function createParticle(randomY) {
        var tone = PALETTE[Math.random() < 0.72 ? (Math.random() < 0.65 ? 0 : 1) : 2];
        var radius = 1.6 + Math.random() * 2.6;
        return {
            x: Math.random() * width,
            y: randomY ? Math.random() * height : height + radius * 4,
            radius: radius,
            vx: (Math.random() - 0.5) * 0.22,
            vy: -(0.14 + Math.random() * 0.28),
            alpha: 0.14 + Math.random() * 0.22,
            phase: Math.random() * Math.PI * 2,
            sway: 0.12 + Math.random() * 0.25,
            tone: tone,
            glow: radius > 2.8 && tone.r > 200
        };
    }

    function resize() {
        width = window.innerWidth || document.documentElement.clientWidth;
        height = window.innerHeight || document.documentElement.clientHeight;
        dpr = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        canvas.style.width = width + "px";
        canvas.style.height = height + "px";
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        var target = getTargetCount(width);
        if (particles.length === 0) {
            for (var i = 0; i < target; i++) {
                particles.push(createParticle(true));
            }
        } else if (particles.length > target) {
            particles.length = target;
        } else {
            while (particles.length < target) {
                particles.push(createParticle(true));
            }
        }
    }

    function drawFrame(animate) {
        ctx.clearRect(0, 0, width, height);

        var maxDist = width < 640 ? 95 : 130;
        var maxDistSq = maxDist * maxDist;

        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];

            if (animate) {
                p.phase += 0.012;
                p.x += p.vx + Math.sin(p.phase) * p.sway * 0.18;
                p.y += p.vy;

                if (p.y < -20) {
                    particles[i] = createParticle(false);
                    p = particles[i];
                } else if (p.x < -20) {
                    p.x = width + 18;
                } else if (p.x > width + 20) {
                    p.x = -18;
                }
            }

            // Subtle connecting lines between nearby particles
            for (var j = i + 1; j < particles.length; j++) {
                var q = particles[j];
                var dx = p.x - q.x;
                var dy = p.y - q.y;
                var distSq = dx * dx + dy * dy;
                if (distSq < maxDistSq) {
                    var lineAlpha = (1 - Math.sqrt(distSq) / maxDist) * 0.065;
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(q.x, q.y);
                    ctx.strokeStyle = "rgba(229, 9, 34, " + lineAlpha.toFixed(4) + ")";
                    ctx.lineWidth = 0.8;
                    ctx.stroke();
                }
            }

            // Soft outer glow for larger accent particles
            if (p.glow) {
                var grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.radius * 4.2);
                grad.addColorStop(0, "rgba(" + p.tone.r + "," + p.tone.g + "," + p.tone.b + "," + (p.alpha * 0.75).toFixed(3) + ")");
                grad.addColorStop(1, "rgba(" + p.tone.r + "," + p.tone.g + "," + p.tone.b + ",0)");
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius * 4.2, 0, Math.PI * 2);
                ctx.fillStyle = grad;
                ctx.fill();
            }

            // Core particle dot
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
            ctx.fillStyle = "rgba(" + p.tone.r + "," + p.tone.g + "," + p.tone.b + "," + p.alpha.toFixed(3) + ")";
            ctx.fill();
        }
    }

    function stop() {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    function tick() {
        drawFrame(true);
        rafId = requestAnimationFrame(tick);
    }

    function start() {
        stop();
        if (reducedMotionQuery && reducedMotionQuery.matches) {
            drawFrame(false);
            return;
        }
        if (!document.hidden) {
            rafId = requestAnimationFrame(tick);
        }
    }

    window.addEventListener("resize", function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            resize();
            if (reducedMotionQuery && reducedMotionQuery.matches) {
                drawFrame(false);
            }
        }, 160);
    });

    document.addEventListener("visibilitychange", function () {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });

    if (reducedMotionQuery && reducedMotionQuery.addEventListener) {
        reducedMotionQuery.addEventListener("change", start);
    }

    resize();
    start();
})();
