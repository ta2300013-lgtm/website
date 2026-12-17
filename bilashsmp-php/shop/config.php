<?php
const STORE_NAME = 'Bilashsmp store';
const SERVER_IP = 'Bilaschsmp.zyphost.de';
const PAYPAL_EMAIL = 'deine-paypal@email.de';   // ANPASSEN
const PUBLIC_URL = 'https://shop.deinedomain.de'; // ANPASSEN, ohne / am Ende
const PAYPAL_SANDBOX = true;                     // nach dem Test auf false
const LIFETIME_FACTOR = 2;
const CURRENCIES = ['EUR'=>['€',1.0], 'USD'=>['$',1.08], 'GBP'=>['£',0.85], 'CHF'=>['CHF',0.94], 'PLN'=>['zł',4.30]]; // feste Kurse

const RANKS = [
 'bilash-plus'=>['name'=>'Bilash+','price'=>4.99,'color'=>'#4f8a3b','tagline'=>'The starter',
   'perks'=>['Bilash+ prefix in chat and tab list','Visible on the leaderboard','1 extra home']],
 'bilash-plusplus'=>['name'=>'Bilash++','price'=>9.99,'color'=>'#1f95a6','tagline'=>'For regulars',
   'perks'=>['Everything in Bilash+','Bilash++ prefix','5 extra homes','Access to /ec and /workbench','Daily kit']],
 'bilash-plusplusplus'=>['name'=>'Bilash+++','price'=>14.99,'color'=>'#d18f0c','tagline'=>'The full package',
   'perks'=>['Everything in Bilash++','Bilash+++ prefix with gradient','10 extra homes','Access to /fly in the home world','Exclusive kit and particle effect','Priority server login']],
];
const CRATES = [
 'rare'=>['name'=>'Rare Crate','price'=>0.20,'color'=>'#8b6b3e','tagline'=>'Nice loot for a small price'],
 'mythic'=>['name'=>'Mythic Crate','price'=>1.00,'color'=>'#8e5ba8','tagline'=>'Mythic rewards inside'],
 'legendary'=>['name'=>'Legendary Crate','price'=>3.00,'color'=>'#d9a406','tagline'=>'Legendary loot'],
 'divine'=>['name'=>'Divine Crate','price'=>5.00,'color'=>'#1f95a6','tagline'=>'The best rewards on the server'],
];
