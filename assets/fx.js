(function () {
    'use strict';

    var canvas = document.getElementById('fx');

    if (!canvas || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    var ctx = canvas.getContext('2d');
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var width = 0;
    var height = 0;
    var particles = [];

    function makeParticle(startAtBottom) {
        return {
            x: Math.random() * width,
            y: startAtBottom ? height + 10 : Math.random() * height,
            r: (Math.random() * 2 + 0.5) * dpr,
            vx: (Math.random() - 0.5) * 0.4 * dpr,
            vy: -(Math.random() * 0.6 + 0.2) * dpr,
            a: Math.random() * 0.6 + 0.2
        };
    }

    function resize() {
        width = canvas.width = window.innerWidth * dpr;
        height = canvas.height = window.innerHeight * dpr;
        canvas.style.width = window.innerWidth + 'px';
        canvas.style.height = window.innerHeight + 'px';
        particles = [];
        var count = Math.min(90, Math.floor(window.innerWidth / 14));

        for (var i = 0; i < count; i++) {
            particles.push(makeParticle(false));
        }
    }

    function frame() {
        ctx.clearRect(0, 0, width, height);

        particles.forEach(function (p, index) {
            p.x += p.vx;
            p.y += p.vy;

            if (p.y < -10) {
                particles[index] = makeParticle(true);
                return;
            }

            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(53, 208, 184, ' + p.a + ')';
            ctx.fill();
        });

        requestAnimationFrame(frame);
    }

    window.addEventListener('resize', resize);
    resize();
    requestAnimationFrame(frame);
})();
