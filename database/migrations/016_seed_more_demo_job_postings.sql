-- Migration 016: Gerçek şirket logolu örnek (Demo) iş ilanları
-- Hafta 14 - Şirket logoları: ilan kartlarında Microsoft, Türkiye İş Bankası ve Tümosan logoları görünsün
-- Bu ilanları ilgili şirketler vermemiştir: şirket adında "(Demo)" eki ve açıklamada tanıtım notu bulunur, maaş yazılmaz
-- Metinlerde noktalı virgül kullanılmamıştır (migrasyon motoru SQL'i noktalı virgülden böler)

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_currency, description, requirements, status, deadline, title_en, description_en, requirements_en)
SELECT u.id, 'Cloud Solution Architect', 'Microsoft (Demo)', 'Tam Zamanlı', 'Hibrit', 'Dublin, İrlanda', 'Kıdemli', 'EUR',
       'Dublin''deki ekipte kurumsal müşterilerin Azure üzerinde bulut mimarisi tasarlamasına ve buluta geçiş süreçlerine liderlik edecek Cloud Solution Architect pozisyonu. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır, ilgili şirketle bağlantısı yoktur.',
       'Azure veya başka bir bulut platformunda en az 5 yıl deneyim, çözüm mimarisi ve müşteri sunumu deneyimi, Azure Solutions Architect sertifikası tercih sebebidir, ileri düzey İngilizce',
       'active', '2027-06-30',
       'Cloud Solution Architect',
       'A Cloud Solution Architect position in the Dublin team, leading enterprise customers in designing cloud architectures on Azure and in their cloud migrations. This is a sample posting created to demonstrate the system and is not affiliated with the company.',
       '5+ years of experience with Azure or another cloud platform, solution architecture and customer presentation experience, Azure Solutions Architect certification is a plus, fluent English'
FROM users u
WHERE LOWER(u.email) = 'elif.kaya@alumni.iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Cloud Solution Architect' AND company_name = 'Microsoft (Demo)');

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_currency, description, requirements, status, deadline, title_en, description_en, requirements_en)
SELECT u.id, 'Şube Müdür Yardımcısı (Kartal Dragos Şubesi)', 'Türkiye İş Bankası (Demo)', 'Tam Zamanlı', 'Ofisten', 'Kartal, İstanbul', 'Orta Seviye', 'TRY',
       'Kartal Dragos Şubesi''nde bireysel ve ticari portföy yönetimi, şube operasyonlarının koordinasyonu ve ekip liderliği görevlerini üstlenecek şube müdür yardımcısı pozisyonu. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır, ilgili şirketle bağlantısı yoktur.',
       'İktisat, işletme veya ilgili bölümlerden lisans mezuniyeti, bankacılıkta en az 4 yıl deneyim, SPK lisansı tercih sebebidir, güçlü iletişim ve liderlik becerileri',
       'active', '2027-06-30',
       'Assistant Branch Manager (Kartal Dragos Branch)',
       'An assistant branch manager position at the Kartal Dragos Branch, responsible for retail and commercial portfolio management, coordinating branch operations and team leadership. This is a sample posting created to demonstrate the system and is not affiliated with the company.',
       'Bachelor''s degree in economics, business administration or a related field, at least 4 years of banking experience, a Capital Markets Board (SPK) licence is a plus, strong communication and leadership skills'
FROM users u
WHERE LOWER(u.email) = 'mert.aydin@alumni.iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Şube Müdür Yardımcısı (Kartal Dragos Şubesi)' AND company_name = 'Türkiye İş Bankası (Demo)');

INSERT INTO job_postings (posted_by_user_id, title, company_name, employment_type, workplace_type, location, experience_level, salary_currency, description, requirements, status, deadline, title_en, description_en, requirements_en)
SELECT u.id, 'Junior Muhasebe Uzmanı', 'Tümosan (Demo)', 'Tam Zamanlı', 'Ofisten', 'Konya, Türkiye', 'Giriş Seviyesi', 'TRY',
       'Konya''daki fabrikada genel muhasebe kayıtları, fatura ve cari hesap takibi, ay sonu kapanış ve raporlama süreçlerinde görev alacak junior muhasebe uzmanı pozisyonu. Bu ilan sistem tanıtımı için oluşturulmuş örnek bir ilandır, ilgili şirketle bağlantısı yoktur.',
       'İktisat, işletme, maliye veya muhasebe bölümlerinden yeni mezun, Tek Düzen Hesap Planı bilgisi, Excel ve tercihen bir ERP programı deneyimi',
       'active', '2027-06-30',
       'Junior Accounting Specialist',
       'A junior accounting specialist position at the plant in Konya, working on general ledger entries, invoice and account tracking, month-end closing and reporting. This is a sample posting created to demonstrate the system and is not affiliated with the company.',
       'Recent graduate in economics, business administration, public finance or accounting, knowledge of the Turkish Uniform Chart of Accounts, Excel and preferably experience with an ERP system'
FROM users u
WHERE LOWER(u.email) = 'dr.aydin@iu.edu.tr'
  AND NOT EXISTS (SELECT 1 FROM job_postings WHERE title = 'Junior Muhasebe Uzmanı' AND company_name = 'Tümosan (Demo)');
