-- Migration 023: BMO LTD.ŞTİ staj ilanının konumu
-- Hafta 14 - "İstanbul Şişli" -> "Şişli, İstanbul" (ilçe, il sırası; diğer ilanlarla aynı biçim).
-- İngilizce sürümde yer adı sözlüğü (lang/places/en.php) bunu "Sisli, Istanbul" olarak gösterir.
-- Kayıt yoksa (yerel/yeni kurulum) hiçbir satır değişmez.

UPDATE job_postings SET location = 'Şişli, İstanbul'
WHERE company_name LIKE 'BMO%' AND TRIM(location) = 'İstanbul Şişli';
