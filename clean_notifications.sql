-- STEP 1 : Nettoyage des titres avec HTML brut
UPDATE notifications
SET title = 'XP Gained! ✨'
WHERE title LIKE '%bi-stars%'
   OR title LIKE '%bi bi-stars%'
   OR title REGEXP '<i[^>]+bi-stars';

UPDATE notifications
SET title = 'Rank Up! 🏆'
WHERE title LIKE '%bi-trophy%'
   OR title LIKE '%bi bi-trophy%'
   OR title REGEXP '<i[^>]+bi-trophy';

UPDATE notifications
SET title = '✅ Cours approuvé !'
WHERE title LIKE '%bi-check-circle%'
   OR title LIKE '%Cours approuvé%'
   OR title REGEXP '<i[^>]+bi-check';

UPDATE notifications
SET title = '📄 Candidature reçue'
WHERE title LIKE '%bi-briefcase%'
   OR title REGEXP '<i[^>]+bi-brief';

UPDATE notifications
SET title = '🔔 Notification'
WHERE title LIKE '%bi-bell%'
   OR title REGEXP '^<i[^>]+>';

-- STEP 2 : Nettoyage sécurité
UPDATE notifications
SET title = TRIM(REGEXP_REPLACE(title, '<[^>]+>', ''))
WHERE title REGEXP '<[a-zA-Z/]';
