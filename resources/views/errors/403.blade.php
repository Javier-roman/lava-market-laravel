<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>403 | LAVA_CORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;900&display=swap" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#000; color:#fff; font-family:'Orbitron',monospace; height:100vh; display:flex; align-items:center; justify-content:center; overflow:hidden; }
        .container { text-align:center; position:relative; z-index:10; }
        .code { font-size:120px; font-weight:900; color:#ff0000; line-height:1; text-shadow:0 0 40px rgba(255,0,0,0.4); animation:glitch 3s infinite; }
        .label { font-size:11px; color:#ff4d00; letter-spacing:6px; margin:16px 0 8px; }
        .message { font-size:10px; color:#444; letter-spacing:3px; margin-bottom:32px; }
        .btn { display:inline-block; border:1px solid rgba(255,77,0,0.4); color:#ff4d00; padding:10px 24px; font-family:'Orbitron',sans-serif; font-size:9px; letter-spacing:3px; text-decoration:none; transition:all 0.2s; }
        .btn:hover { background:rgba(255,77,0,0.1); border-color:#ff4d00; }
        @keyframes glitch {
            0%,90%,100% { text-shadow:0 0 40px rgba(255,0,0,0.4); }
            92% { text-shadow:4px 0 #ff0000,-4px 0 #00ffff,0 0 40px rgba(255,0,0,0.4); transform:translateX(2px); }
            94% { text-shadow:-4px 0 #ff0000,4px 0 #00ffff,0 0 40px rgba(255,0,0,0.4); transform:translateX(-2px); }
            96% { text-shadow:4px 0 #ff0000,-4px 0 #00ffff,0 0 40px rgba(255,0,0,0.4); transform:translateX(0); }
        }
        canvas { position:fixed; inset:0; z-index:0; opacity:0.3; }
    </style>
</head>
<body>
    <canvas id="c"></canvas>
    <div class="container">
        <div class="code">403</div>
        <div class="label">ACCESS_DENIED</div>
        <div class="message">UNAUTHORIZED_NODE_DETECTED // PERMISSION_DENIED</div>
        <a href="/" class="btn">RETURN_TO_SURFACE</a>
    </div>
    <script>
    const c=document.getElementById('c'),ctx=c.getContext('2d');
    c.width=window.innerWidth;c.height=window.innerHeight;
    let pts=[];for(let i=0;i<40;i++)pts.push({x:Math.random()*c.width,y:Math.random()*c.height,vx:(Math.random()-.5)*.8,vy:(Math.random()-.5)*.8,r:Math.random()*60+20});
    (function loop(){ctx.fillStyle='rgba(0,0,0,0.15)';ctx.fillRect(0,0,c.width,c.height);
    pts.forEach(p=>{p.x+=p.vx;p.y+=p.vy;if(p.x<-100||p.x>c.width+100)p.vx*=-1;if(p.y<-100||p.y>c.height+100)p.vy*=-1;
    const g=ctx.createRadialGradient(p.x,p.y,0,p.x,p.y,p.r);g.addColorStop(0,'#ff0000');g.addColorStop(1,'transparent');
    ctx.fillStyle=g;ctx.globalCompositeOperation='screen';ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);ctx.fill();
    ctx.globalCompositeOperation='source-over';});requestAnimationFrame(loop);})();
    </script>
</body>
</html>
