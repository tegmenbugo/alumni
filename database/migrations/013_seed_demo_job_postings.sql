-- Migration 013: Canlı Tanıtım İçin Örnek (Demo) İş İlanları
-- Hafta 13 - Deployment: Canlı sistemde ilan sayfası boş görünmesin ve döviz çevirisi gösterilebilsin
-- Şirketler kurgusaldır, ilan açıklamalarında tanıtım amaçlı oldukları belirtilir.
-- Her ilan yalnızca ilan sahibi kullanıcı varsa ve aynı başlıkta ilan yoksa eklenir (tekrar çalıştırmaya dayanıklı).

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_min, salary_max, salary_currency, description, requirements, status, deadline)
SELECT u.id, 'Junior Data Analyst', 'Lale Analytics (Demo)', 'Tam Zamanlı', 'Hibrit', 'İstanbul, Türkiye', 'Giriş Seviyesi', 45000, 65000, 'TRY',
       'Satış ve müşteri verilerini analiz edecek, Power BI panoları hazırlayacak ekip arkadaşı arıyoruz. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır.',
       'SQL, Excel, Power BI veya Tableau, temel istatistik bilgisi', 'active', '2027-06-30'
FROM users u
WHERE LOWER(u.email) = 'elif.kaya@alumni.iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Junior Data Analyst');

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_min, salary_max, salary_currency, description, requirements, status, deadline)
SELECT u.id, 'İş Zekası (BI) Stajyeri', 'Galata Fintech Labs (Demo)', 'Staj', 'Ofisten', 'İstanbul, Türkiye', 'Stajyer', 25000, 30000, 'TRY',
       'Finans raporlama ekibimizde 3 aylık yaz stajı. YBS öğrencilerine öncelik verilir. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır.',
       'Excel, temel SQL, raporlamaya ilgi, 3. veya 4. sınıf öğrencisi olmak', 'active', '2027-05-31'
FROM users u
WHERE LOWER(u.email) = 'mert.aydin@alumni.iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'İş Zekası (BI) Stajyeri');

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_min, salary_max, salary_currency, description, requirements, status, deadline)
SELECT u.id, 'Remote PHP Backend Developer', 'Northwind Software (Demo)', 'Tam Zamanlı', 'Uzaktan / Remote', 'Berlin, Almanya', 'Orta Seviye', 2500, 3500, 'EUR',
       'REST API ve MVC tabanlı web uygulamaları geliştirecek uzaktan çalışan backend geliştirici. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır.',
       'PHP 8, MySQL veya SQLite, Docker, REST API tasarımı, Git', 'active', '2027-06-30'
FROM users u
WHERE LOWER(u.email) = 'dr.aydin@iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Remote PHP Backend Developer');

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_min, salary_max, salary_currency, description, requirements, status, deadline)
SELECT u.id, 'Data Engineer', 'Atlas Data Co. (Demo)', 'Tam Zamanlı', 'Uzaktan / Remote', 'Londra, Birleşik Krallık', 'Kıdemli', 4000, 5500, 'USD',
       'Veri ambarı ve ETL süreçlerini kuracak, bulut tabanlı veri altyapısından sorumlu kıdemli mühendis. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır.',
       'Python, SQL, ETL araçları, bulut platformları, 3 yıl ve üzeri deneyim', 'active', '2027-06-30'
FROM users u
WHERE LOWER(u.email) = 'mert.aydin@alumni.iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Data Engineer');
