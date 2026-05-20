/**
 * NextGen Student Core
 * Global utilities for the student dashboard area.
 * Aligned with WR3A Cahier des Charges v4.0.
 */
'use strict';

window.NextGen = window.NextGen || {};

NextGen.xp = {
    // Updated metal-series ranks with symbols
    THRESHOLDS: [
        { min: 0,    max: 99,   label: 'Bronze',   badge: 'Bronze',   color: '#cd7f32', symbol: '<i class="bi bi-trophy-fill" style="color:#CD7F32"></i>' },
        { min: 100,  max: 299,  label: 'Silver',   badge: 'Argent',   color: '#c0c0c0', symbol: '<i class="bi bi-trophy-fill" style="color:#C0C0C0"></i>' },
        { min: 300,  max: 699,  label: 'Gold',     badge: 'Or',       color: '#FFD700', symbol: '<i class="bi bi-trophy-fill" style="color:#FFD700"></i>' },
        { min: 700,  max: 1499, label: 'Platinum', badge: 'Platine',  color: '#e5e4e2', symbol: '<i class="bi bi-disc-fill"></i>' },
        { min: 1500, max: Infinity, label: 'Diamond', badge: 'Diamant', color: '#b9f2ff', symbol: '<i class="bi bi-gem"></i>' }
    ],

    /**
     * Get level information based on XP score
     */
    getLevelInfo: function(xp) {
        const score = parseInt(xp) || 0;
        const level = this.THRESHOLDS.find(t => score >= t.min && score <= t.max);
        
        // Calculate progress to next level
        let progress = 0;
        let nextMin = level.max + 1;
        if (level.max !== Infinity) {
            const range = level.max - level.min + 1;
            const currentOffset = score - level.min;
            progress = Math.min(100, Math.floor((currentOffset / range) * 100));
        } else {
            progress = 100;
        }

        return {
            ...level,
            score: score,
            progress: progress,
            nextThreshold: nextMin
        };
    },

    /**
     * Visual feedback for XP Gain (Confetti/Toast)
     */
    triggerGainEffect: function(amount, reason = "Gain d'expérience") {
        console.log(`%c <i class="bi bi-stars"></i> XP gained: +${amount} (${reason})`, 'color: #FFD700; font-weight: bold;');
        
        // Dispatch global event for listeners (like dashboard progress bars)
        const event = new CustomEvent('nextgen:xpGain', { 
            detail: { amount, reason, timestamp: Date.now() } 
        });
        document.dispatchEvent(event);

        // Simple toast feedback
        if (window.showToast) {
            window.showToast(`+${amount} XP ${reason ? '- ' + reason : ''}`, 'success');
        }
    }
};

NextGen.utils = {
    formatDate: function(date) {
        const d = new Date(date);
        return d.toLocaleDateString('fr-FR', { month: 'short', day: 'numeric' });
    },
    
    showToast: function(message, type = 'info') {
        if (window.showToast) {
            window.showToast(message, type);
        } else {
            console.log(`[Toast] ${type}: ${message}`);
        }
    },

    getQueryParam: function(param) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(param);
    }
};
