-- Migration 017: Örnek (Demo) ilanlara aylık maaş
-- Hafta 14 - Microsoft 5.200 EUR, Türkiye İş Bankası 110.000 TRY, Tümosan 53.450 TRY (tek değer: salary_min = salary_max)

UPDATE job_postings SET salary_min = 5200, salary_max = 5200, salary_currency = 'EUR'
WHERE company_name = 'Microsoft (Demo)' AND title = 'Cloud Solution Architect';

UPDATE job_postings SET salary_min = 110000, salary_max = 110000, salary_currency = 'TRY'
WHERE company_name = 'Türkiye İş Bankası (Demo)' AND title = 'Şube Müdür Yardımcısı (Kartal Dragos Şubesi)';

UPDATE job_postings SET salary_min = 53450, salary_max = 53450, salary_currency = 'TRY'
WHERE company_name = 'Tümosan (Demo)' AND title = 'Junior Muhasebe Uzmanı';
