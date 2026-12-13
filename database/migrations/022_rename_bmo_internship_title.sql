-- Migration 022: BMO LTD.ŞTİ staj ilanının başlığı
-- Hafta 14 - "Mobil dev. Stajyeri" -> "Mobile Development Stajyeri"; İngilizce sürümde "Mobile Development Intern"
-- İlan canlıda bir kullanıcı tarafından girildi; kayıt yoksa (yerel/yeni kurulum) hiçbir satır değişmez.

UPDATE job_postings SET title = 'Mobile Development Stajyeri', title_en = 'Mobile Development Intern'
WHERE company_name LIKE 'BMO%' AND TRIM(title) = 'Mobil dev. Stajyeri';
