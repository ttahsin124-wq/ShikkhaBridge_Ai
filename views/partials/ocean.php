<?php /* Underwater environment behind every page. Styled in ocean.css, animated by ocean.js. Purely decorative. */ ?>
<div class="ocean" aria-hidden="true">
  <div class="ocean-depth"></div>
  <div class="ocean-surface"></div>
  <div class="ocean-caustics"></div>
  <div class="ocean-rays">
    <i style="--x:8%;--w:7vw;--r:14deg;--a:.07;--d:26s;--b:18px"></i>
    <i style="--x:22%;--w:3vw;--r:9deg;--a:.09;--d:21s;--delay:-6s;--b:10px"></i>
    <i class="warm" style="--x:35%;--w:10vw;--r:11deg;--a:.06;--d:31s;--delay:-12s;--b:24px"></i>
    <i style="--x:52%;--w:2.2vw;--r:7deg;--a:.1;--d:19s;--delay:-3s;--b:8px"></i>
    <i style="--x:63%;--w:6vw;--r:5deg;--a:.065;--d:28s;--delay:-17s;--b:16px"></i>
    <i style="--x:78%;--w:3.5vw;--r:3deg;--a:.08;--d:23s;--delay:-9s;--b:12px"></i>
    <i style="--x:90%;--w:8vw;--r:1deg;--a:.05;--d:34s;--delay:-21s;--b:22px"></i>
  </div>
  <div class="ocean-abyss"></div>
  <canvas class="ocean-canvas"></canvas>
</div>
