-- Migration 015: İş ilanları için isteğe bağlı İngilizce alanlar
-- Hafta 14 - Türkçe / İngilizce arayüz: İngilizce arayüzde bu alanlar doluysa gösterilir, boşsa orijinal metin
-- Türkçe arayüz her zaman orijinal (title, description, requirements) alanlarını gösterir
-- Not: Migrasyon motoru SQL'i noktalı virgülden böldüğü için metinlerde noktalı virgül kullanılmamıştır

ALTER TABLE job_postings ADD COLUMN title_en VARCHAR(120);

ALTER TABLE job_postings ADD COLUMN description_en TEXT;

ALTER TABLE job_postings ADD COLUMN requirements_en TEXT;

UPDATE job_postings SET title_en = 'Junior Data Analyst',
    description_en = 'We are looking for a teammate to analyze sales and customer data and build Power BI dashboards. This is a sample posting created to demonstrate the system.',
    requirements_en = 'SQL, Excel, Power BI or Tableau, basic statistics'
WHERE title = 'Junior Data Analyst' AND company_name = 'Lale Analytics (Demo)';

UPDATE job_postings SET title_en = 'Business Intelligence (BI) Intern',
    description_en = 'A 3-month summer internship in our financial reporting team. MIS students are preferred. This is a sample posting created to demonstrate the system.',
    requirements_en = 'Excel, basic SQL, interest in reporting, 3rd or 4th year student'
WHERE title = 'İş Zekası (BI) Stajyeri' AND company_name = 'Galata Fintech Labs (Demo)';

UPDATE job_postings SET title_en = 'Remote PHP Backend Developer',
    description_en = 'A remote backend developer who will build REST API and MVC based web applications. This is a sample posting created to demonstrate the system.',
    requirements_en = 'PHP 8, MySQL or SQLite, Docker, REST API design, Git'
WHERE title = 'Remote PHP Backend Developer' AND company_name = 'Northwind Software (Demo)';

UPDATE job_postings SET title_en = 'Data Engineer',
    description_en = 'A senior engineer who will set up the data warehouse and ETL processes and own the cloud-based data infrastructure. This is a sample posting created to demonstrate the system.',
    requirements_en = 'Python, SQL, ETL tools, cloud platforms, 3+ years of experience'
WHERE title = 'Data Engineer' AND company_name = 'Atlas Data Co. (Demo)';

UPDATE job_postings SET title_en = 'Junior Backend Developer (PHP & MySQL)',
    description_en = 'A backend position for our graduates and final-year students.'
WHERE title = 'Junior Backend Developer (PHP & MySQL)' AND company_name = 'Trendyol';
