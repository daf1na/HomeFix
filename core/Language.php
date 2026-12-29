<?php
declare(strict_types=1);

/** Small site-wide Albanian/English text layer. */
final class Language
{
    public static function current(): string
    {
        return ($_SESSION['hf_language'] ?? 'sq') === 'en' ? 'en' : 'sq';
    }

    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    public static function scriptStrings(): array
    {
        return self::isEnglish()
            ? ['error' => 'An unexpected error occurred.', 'success' => 'Done.', 'loading' => 'Please wait…', 'send' => 'Send', 'cancel' => 'Cancel', 'confirm' => 'Are you sure?', 'saved' => 'Changes saved.']
            : ['error' => 'Ndodhi një gabim i papritur.', 'success' => 'U krye.', 'loading' => 'Ju lutem prisni…', 'send' => 'Dërgo', 'cancel' => 'Anulo', 'confirm' => 'Jeni i sigurt?', 'saved' => 'Ndryshimet u ruajtën.'];
    }

    public static function initialize(): void
    {
        $requested = $_GET['lang'] ?? null;
        if (is_string($requested) && in_array($requested, ['sq', 'en'], true)) {
            $_SESSION['hf_language'] = $requested;
        }
    }

    public static function switchHref(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $query = [];
        parse_str((string) (parse_url($uri, PHP_URL_QUERY) ?? ''), $query);
        $query['lang'] = self::current() === 'sq' ? 'en' : 'sq';
        return $path . '?' . http_build_query($query);
    }

    /** Translate rendered interface copy while leaving user content untouched. */
    public static function translateHtml(string $html): string
    {
        if (self::current() !== 'en') {
            return $html;
        }

        static $translations = [
            'HOMEFIX lidh klientët me mjeshtra të verifikuar për riparime, instalime, mirëmbajtje dhe renovime.' => 'HOMEFIX connects customers with verified professionals for repairs, installations, maintenance, and renovations.',
            'Të gjitha të drejtat e rezervuara.' => 'All rights reserved.',
            'Projekt universitar' => 'University project',
            'Çdo riparim fillon me mjeshtrin e duhur.' => 'Every repair starts with the right professional.',
            'Menuja kryesore' => 'Main menu', 'Ballina' => 'Home', 'Shërbimet' => 'Services',
            'Gjej mjeshtër' => 'Find a professional', 'SmartMatch' => 'SmartMatch',
            'Rreth nesh' => 'About us', 'Kontakti' => 'Contact', 'Navigimi' => 'Navigation',
            'Paneli im' => 'My dashboard', 'Paneli' => 'Dashboard', 'Mesazhet' => 'Messages',
            'Rezervimet' => 'Bookings', 'Të preferuarit' => 'Favorites', 'Vlerësimet' => 'Reviews',
            'Cilësimet' => 'Settings', 'Dil' => 'Log out', 'Kyçu' => 'Log in',
            'Kyçuni' => 'Log in', 'Regjistrohu' => 'Sign up', 'Mjeshtër' => 'Professional',
            'Klient' => 'Customer', 'Administrator' => 'Administrator',
            'Elektricist' => 'Electrician', 'Hidraulik' => 'Plumber', 'Piktor' => 'Painter',
            'Murator' => 'Mason', 'Montues mobiliesh' => 'Furniture assembler',
            'Teknik klimatizimi' => 'HVAC technician', 'Renovime' => 'Renovations',
            'Pastrim' => 'Cleaning', 'Marangoz' => 'Carpenter',
            'Mirë se erdhët përsëri' => 'Welcome back',
            'Hyni në llogarinë tuaj për të menaxhuar rezervimet, mesazhet dhe profilin.' => 'Log in to manage your bookings, messages, and profile.',
            'Shkruani email-in dhe fjalëkalimin tuaj.' => 'Enter your email and password.',
            'Email' => 'Email', 'Fjalëkalimi' => 'Password', 'Shfaq' => 'Show',
            'Më mbaj të kyçur në këtë pajisje (30 ditë)' => 'Keep me logged in on this device (30 days)',
            'Nuk keni llogari?' => 'Don’t have an account?',
            'Na kontaktoni, jemi këtu për <span>t’ju ndihmuar.</span>' => 'Contact us, we’re here to <span>help.</span>',
            'Dërgoni një mesazh' => 'Send us a message',
            'Plotësoni formularin dhe ekipi ynë do t’ju kontaktojë përmes email-it ose telefonit.' => 'Fill out the form and our team will contact you by email or phone.',
            'Emri' => 'First name', 'Mbiemri' => 'Last name', 'Telefoni' => 'Phone',
            'Subjekti' => 'Subject', 'Mesazhi' => 'Message', 'Dërgo mesazhin' => 'Send message',
            'Zgjidhni llojin e llogarisë' => 'Choose an account type',
            'Të dhënat personale' => 'Personal details', 'Të dhënat profesionale' => 'Professional details',
            'Kategoria kryesore' => 'Main category', 'Profesioni' => 'Profession',
            'Vite përvojë' => 'Years of experience', 'Adresa e punës' => 'Work address',
            'Biografia profesionale' => 'Professional biography', 'Shërbimi kryesor' => 'Main service',
            'Çmimi bazë (€)' => 'Base price (€)', 'Foto profili (JPG/PNG/WEBP, max 2 MB)' => 'Profile photo (JPG/PNG/WEBP, max 2 MB)',
            'Foto e punës (portofol)' => 'Work photo (portfolio)',
            'Pranoj kushtet e përdorimit dhe politikën e privatësisë së HOMEFIX.' => 'I accept HOMEFIX’s terms of use and privacy policy.',
            'Krijo llogarinë' => 'Create account', 'Keni llogari?' => 'Already have an account?',
            'Gjej mjeshtrin e duhur' => 'Find the right professional', 'Filtrat' => 'Filters',
            'Pastro' => 'Clear', 'Kategoria' => 'Category', 'Qyteti' => 'City',
            'Vlerësimi minimal' => 'Minimum rating', 'Përvoja minimale' => 'Minimum experience',
            'Vetëm të disponueshëm' => 'Available only', 'Vetëm të verifikuar' => 'Verified only',
            'Zbato filtrat' => 'Apply filters', 'Rendit sipas:' => 'Sort by:',
            'Pastro preferencat' => 'Clear preferences', 'Shërbimi ose emri' => 'Service or name',
            'Çmimi min (€)' => 'Min. price (€)', 'Çmimi max (€)' => 'Max. price (€)',
            'Kategoritë kryesore' => 'Main categories', 'Shërbimet dhe çmimet orientuese' => 'Services and indicative prices',
            'Të gjitha' => 'All', 'Rezervo' => 'Book', 'Profili' => 'Profile',
            'Të gjitha shërbimet për shtëpinë tuaj' => 'All the services your home needs',
            'Shfletoni kategoritë tona, krahasoni çmimet transparente dhe rezervoni drejtpërdrejt me mjeshtra të verifikuar.' => 'Browse our categories, compare transparent prices, and book verified professionals directly.',
            'Provo SmartMatch' => 'Try SmartMatch', 'Përshkruani problemin, ne gjejmë mjeshtrin' => 'Describe the problem and we’ll find the right professional',
            'Çfarë problemi keni?' => 'What problem do you have?', 'Gjej mjeshtrin më të mirë' => 'Find the best professional',
            'Rezultatet e renditura' => 'Ranked results', 'Analiza e kërkesës' => 'Request analysis',
            'HOMEFIX lidh familjet me <span>mjeshtrat më të besueshëm.</span>' => 'HOMEFIX connects families with <span>trusted professionals.</span>',
            'Misioni ynë' => 'Our mission', 'Vizioni ynë' => 'Our vision',
            'Çfarë na udhëheq çdo ditë' => 'What guides us every day',
            'Si e mbajmë platformën të besueshme' => 'How we keep the platform trustworthy',
            'Na kontaktoni' => 'Contact us', 'Lexo rreth nesh' => 'Learn about us',
            'Shiko profilin' => 'View profile', 'I verifikuar' => 'Verified', 'Në verifikim' => 'Pending verification',
            'vite përvojë' => 'years of experience', 'vlerësime' => 'reviews',
            'nga' => 'from', 'Çmim me kërkesë' => 'Price on request',
            'Shiko të gjitha kategoritë dhe shërbimet' => 'View all categories and services',
            'Kategoritë më të kërkuara' => 'Popular categories',
            'Zgjidhni shërbimin që ju nevojitet dhe shihni mjeshtrat e disponueshëm.' => 'Choose the service you need and see available professionals.',
            'Riparimet e shtëpisë, <span>më të lehta se kurrë.</span>' => 'Home repairs, <span>easier than ever.</span>',
            'Gjeni mjeshtra të besueshëm, krahasoni shërbimet dhe rezervoni profesionistin e duhur për çdo nevojë.' => 'Find trusted professionals, compare services, and book the right person for every job.',
            'Çfarë shërbimi ju nevojitet?' => 'What service do you need?', 'Në cilin qytet?' => 'Which city?',
            'Kërko tani' => 'Search now', 'Mjeshtrat më të vlerësuar' => 'Top-rated professionals',
            'Shiko të gjithë' => 'View all', 'Çfarë thonë klientët tanë' => 'What our customers say',
            'Para' => 'Previous', 'Pas' => 'Next', 'Bashkohuni me HOMEFIX dhe gjeni klientë të rinj.' => 'Join HOMEFIX and find new customers.',
            'Krijoni profilin tuaj, shtoni shërbimet dhe portofolin, dhe menaxhoni rezervimet nga një panel i vetëm.' => 'Create your profile, add services and portfolio photos, and manage bookings from one dashboard.',
            'Regjistrohu si mjeshtër' => 'Join as a professional',
            'Shërbimi:' => 'Service:', 'Orari i punës' => 'Working hours', 'Çmimi fillestar' => 'Starting price',
            'Rreth mjeshtrit' => 'About the professional', 'Shërbimet dhe çmimet' => 'Services and prices',
            'Portofoli' => 'Portfolio', 'Vlerësimet e klientëve' => 'Customer reviews',
            'Ende nuk ka vlerësime.' => 'There are no reviews yet.',
            'Kopertina e punës së' => 'Work cover photo of',
            'Hap menunë' => 'Open menu', 'Mbyll menunë' => 'Close menu',
            'Kthehu te faqja publike' => 'Back to public site',
            'Krijoni profilin tuaj' => 'Create your profile', 'Bashkohu si mjeshtër' => 'Join as a professional',
            'Përvoja' => 'Experience', 'Vlerësimi' => 'Rating', 'Rezervimet' => 'Bookings',
            'Njoftimet' => 'Notifications', 'Shëno të lexuara' => 'Mark as read',
        ];

        $translations += [
            'Çdo riparim fillon me mjeshtrin e duhur.' => 'Every repair starts with the right professional.',
            'Rezervimet' => 'Bookings', 'Të preferuarit' => 'Favorites', 'Vlerësimet' => 'Reviews',
            'Shërbimi:' => 'Service:',
            'Instalime elektrike, priza, panele dhe ndriçim i sigurt.' => 'Safe electrical installations, outlets, panels, and lighting.',
            'Riparim rrjedhjesh, tubacione, banja dhe kuzhina.' => 'Leak repairs, piping, bathrooms, and kitchens.',
            'Lyerje të brendshme dhe të jashtme me përfundim të pastër.' => 'Interior and exterior painting with a clean finish.',
            'Suvatim, pllaka, mure dhe punime ndërtimore cilësore.' => 'Plastering, tiling, walls, and quality construction work.',
            'Montim profesional i mobilieve, dollapëve dhe rafteve.' => 'Professional assembly of furniture, cabinets, and shelves.',
            'Montim, servis, pastrim dhe riparim i klimatizuesve.' => 'Installation, servicing, cleaning, and repair of air conditioners.',
            'Renovime të plota të banesës, banjës dhe kuzhinës.' => 'Complete renovations of homes, bathrooms, and kitchens.',
            'Pastrim profesional i thellë dhe pastrim pas punimeve.' => 'Professional deep cleaning and post-construction cleaning.',
            'Punime me dru, dyer, dritare dhe mobilie me porosi.' => 'Woodwork, doors, windows, and custom furniture.',
            'HOMEFIX lidh familjet me ' => 'HOMEFIX connects families with ',
            'mjeshtrat më të besueshëm.' => 'trusted professionals.',
            'Misioni ynë është ta bëjmë riparimin e shtëpisë të thjeshtë, transparent dhe të sigurt për çdo familje, dhe t’u japim mjeshtrave të ndershëm klientë të rinj çdo ditë.' => 'Our mission is to make home repairs simple, transparent, and safe for every family, while helping honest professionals find new customers every day.',
            'Një vend ku riparimi gjen mjeshtrin e duhur' => 'Where every repair finds the right professional',
            'T’u mundësojmë klientëve të gjejnë, krahasojnë dhe rezervojnë mjeshtra të besueshëm për çdo nevojë të shtëpisë, brenda pak minutash.' => 'Help customers find, compare, and book trusted professionals for any home need in just minutes.',
            'Të jemi platforma e parë që mendon çdokush kur i duhet një elektricist, hidraulik, piktor apo cilido mjeshtër tjetër.' => 'Be the first platform people think of when they need an electrician, plumber, painter, or any other professional.',
            'Çdo mjeshtër në HOMEFIX kalon verifikimin tonë, ndërsa çdo klient ka në dispozicion profilin, portofolin, çmimet dhe vlerësimet reale para se të vendosë.' => 'Every professional on HOMEFIX is verified. Customers can review profiles, portfolios, prices, and real ratings before deciding.',
            'Katër parime që kemi ndërtuar në çdo pjesë të platformës.' => 'Four principles built into every part of our platform.',
            'Gati të gjeni mjeshtrin e duhur, apo të gjeni klientë të rinj?' => 'Ready to find the right professional or reach new customers?',
            'Klientët mund të rezervojnë në pak minuta, ndërsa mjeshtrat mund të krijojnë profilin e tyre falas.' => 'Customers can book in minutes, and professionals can create a profile for free.',
            'Asnjë mjeshtër nuk u gjet' => 'No professionals found',
            'Provoni të ndryshoni filtrat ose kërkoni në një qytet tjetër.' => 'Try changing your filters or searching another city.',
            'Pastro filtrat' => 'Clear filters',
            'Jeni mjeshtër profesionist?' => 'Are you a professional?',
            'Krijoni profilin tuaj dhe filloni të merrni kërkesa nga klientë të rinj.' => 'Create your profile and start receiving requests from new customers.',
            'Keni një problem me një rezervim?' => 'Having an issue with a booking?',
            'Kyçuni për të parë statusin dhe për të shkruar drejtpërdrejt mjeshtrit.' => 'Log in to check the status and message the professional directly.',
            'Dëshironi të na njihni më mirë?' => 'Would you like to learn more about us?',
            'Mësoni më shumë për misionin, vlerat dhe angazhimet tona.' => 'Learn more about our mission, values, and commitments.',
            'Shkruani pyetjen ose kërkesën tuaj…' => 'Type your question or request…',
            'Nuk ka shërbime në këtë kategori' => 'There are no services in this category',
            'Zgjidhni një kategori tjetër ose shikoni të gjithë mjeshtrat.' => 'Choose another category or browse all professionals.',
            'Algoritmi bazohet në rregulla (rule-based) dhe është i përgatitur për integrim të ardhshëm me AI.' => 'The algorithm is rule-based and ready for future AI integration.',
            'Përshkruani përvojën, certifikimet dhe llojet e punëve që kryeni.' => 'Describe your experience, certifications, and the types of work you do.',
            'Kërkoni mjeshtra sipas kategorisë, qytetit dhe vlerësimit.' => 'Search for professionals by category, city, and rating.',
            'Gjeni mjeshtra të verifikuar' => 'Find verified professionals',
            'Na kontaktoni, jemi këtu për <span>t’ju ndihmuar.</span>' => 'Contact us, we’re here to <span>help.</span>',
            'Keni pyetje mbi shërbimet, rezervimet ose bashkëpunimin si mjeshtër? Shkruani na dhe do t’ju përgjigjemi sa më shpejt.' => 'Questions about our services, bookings, or joining as a professional? Send us a message and we’ll reply as soon as possible.',
            'Jeni mjeshtër profesionist?' => 'Are you a professional?',
            'Krijoni profilin tuaj dhe filloni të merrni kërkesa nga klientë të rinj.' => 'Create your profile and start receiving requests from new customers.',
            'Keni një problem me një rezervim?' => 'Having an issue with a booking?',
            'Kyçuni për të parë statusin dhe për të shkruar drejtpërdrejt mjeshtrit.' => 'Log in to check the status and message the professional directly.',
            'Dëshironi të na njihni më mirë?' => 'Would you like to learn more about us?',
            'Mësoni më shumë për misionin, vlerat dhe angazhimet tona.' => 'Learn more about our mission, values, and commitments.',
            'Shkruani pyetjen ose kërkesën tuaj…' => 'Type your question or request…',
            'Përshkruani problemin, ne gjejmë mjeshtrin' => 'Describe the problem and we’ll find the right professional',
            'SmartMatch identifikon kategorinë dhe qytetin nga teksti juaj, pastaj i rendit mjeshtrat sipas vlerësimit, çmimit, përvojës, disponueshmërisë dhe verifikimit.' => 'SmartMatch identifies the category and city from your description, then ranks professionals by rating, price, experience, availability, and verification.',
            'Algoritmi bazohet në rregulla (rule-based) dhe është i përgatitur për integrim të ardhshëm me AI.' => 'The algorithm is rule-based and ready for future AI integration.',
            'Nuk ka shërbime në këtë kategori' => 'There are no services in this category',
            'Zgjidhni një kategori tjetër ose shikoni të gjithë mjeshtrat.' => 'Choose another category or browse all professionals.',
            'Ende nuk ka foto në portofol.' => 'There are no portfolio photos yet.',
            'I disponueshëm' => 'Available', 'Jo i disponueshëm' => 'Unavailable',
            'E hënë' => 'Monday', 'E martë' => 'Tuesday', 'E mërkurë' => 'Wednesday',
            'E enjte' => 'Thursday', 'E premte' => 'Friday', 'E shtunë' => 'Saturday', 'E diel' => 'Sunday',
            'Pranuar' => 'Accepted', 'Në pritje' => 'Pending', 'Në proces' => 'In progress',
            'Përfunduar' => 'Completed', 'Anuluar' => 'Cancelled', 'Refuzuar' => 'Declined',
            'Profili profesional' => 'Professional profile', 'Rezervimet e mia' => 'My bookings',
            'Kërko mjeshtër' => 'Find a professional', 'Përmbledhja' => 'Overview',
            'Vlerësimi mesatar' => 'Average rating', 'Puna e përfunduar' => 'Completed jobs',
            'Shërbimet e mia' => 'My services', 'Kalendari' => 'Calendar', 'Statistikat' => 'Statistics',
            'Mjeshtrat më të mirë' => 'Top professionals', 'Shfaq të gjitha' => 'View all',
            'Ruaj ndryshimet' => 'Save changes', 'Përditëso profilin' => 'Update profile',
            'Shto shërbim' => 'Add service', 'Përditëso' => 'Update', 'Fshi' => 'Delete',
            'Kthehu' => 'Back', 'Kthehu te rezervimet' => 'Back to bookings',
            'Kërko' => 'Search', 'Kërkimi' => 'Search', 'Përshkrimi' => 'Description',
            'Data' => 'Date', 'Ora' => 'Time', 'Adresa' => 'Address', 'Çmimi' => 'Price',
            'Statusi' => 'Status', 'Veprimet' => 'Actions', 'Detajet' => 'Details',
            'Ruaj' => 'Save', 'Anulo' => 'Cancel', 'Konfirmo' => 'Confirm',
            'Po' => 'Yes', 'Jo' => 'No', 'Mbyll' => 'Close', 'Hap' => 'Open',
            'Përgjigju' => 'Reply', 'Dërgo' => 'Send', 'Shkarko' => 'Download',
            'Asnjë rezultat nuk u gjet' => 'No results found', 'Nuk ka të dhëna.' => 'No data available.',
            'Ju lutem prisni…' => 'Please wait…', 'Ngarko më shumë' => 'Load more',
            'Shfaq më shumë' => 'Show more', 'Shfaq më pak' => 'Show less',
            'Na kontaktoni, jemi këtu për <span>t\'ju ndihmuar.</span>' => 'Contact us, we’re here to <span>help.</span>',
            'Keni pyetje mbi shërbimet, rezervimet ose bashkëpunimin si mjeshtër? Shkruani na dhe do t\'ju përgjigjemi sa më shpejt.' => 'Questions about our services, bookings, or joining as a professional? Message us and we’ll reply as soon as possible.',
            'Plotësoni formularin dhe ekipi ynë do t\'ju kontaktojë përmes email-it ose telefonit.' => 'Complete the form and our team will contact you by email or phone.',
            'Keni pyetje?' => 'Have a question?',
            'Përshkruani shërbimin që ju nevojitet dhe qytetin tuaj.' => 'Describe the service you need and your city.',
            'Besueshmëri, transparencë dhe rezultate të qëndrueshme' => 'Trust, transparency, and lasting results',
            'Krijoni profilin tuaj, shtoni shërbimet dhe portofolin, dhe menaxhoni rezervimet nga një panel i vetëm.' => 'Create your profile, add services and portfolio photos, and manage bookings from one dashboard.',
            'Keni nevojë për ndihmë?' => 'Need help?',
            'Na shkruani' => 'Message us', 'Na telefononi' => 'Call us',
            'Të dhënat e kontaktit' => 'Contact details', 'Emri *' => 'First name *',
            'Mbiemri *' => 'Last name *', 'Email *' => 'Email *', 'Telefoni' => 'Phone',
            'Shërbimi' => 'Service', 'Kërkesa' => 'Request', 'Mesazhi *' => 'Message *',
            'Dërgo mesazhin' => 'Send message', 'Dërgoni një mesazh' => 'Send us a message',
            'Hyni në llogarinë tuaj' => 'Log in to your account', 'Hyni' => 'Log in',
            'Krijoni llogari' => 'Create account', 'Konfirmoni fjalëkalimin' => 'Confirm password',
            'Fjalëkalimi i ri' => 'New password', 'Fjalëkalimi aktual' => 'Current password',
            'Përshkrimi i problemit' => 'Describe the problem', 'Zgjidhni qytetin' => 'Choose a city',
            'Të gjitha qytetet' => 'All cities', 'Çdo qytet' => 'Any city',
            'Çmimi minimal' => 'Minimum price', 'Çmimi maksimal' => 'Maximum price',
            'Përvoja minimale' => 'Minimum experience', 'Vlerësimi minimal' => 'Minimum rating',
            'Rezervo tani' => 'Book now', 'Kërko mjeshtra' => 'Find professionals',
            'Nuk u gjetën mjeshtra' => 'No professionals found',
            'Shiko më shumë' => 'See more', 'Shiko detajet' => 'View details',
            'Punë të përfunduara' => 'Completed jobs', 'Profili u përditësua.' => 'Profile updated.',
            'Nuk ka rezervime.' => 'There are no bookings.', 'Nuk ka mesazhe.' => 'There are no messages.',
            'Shkruani një mesazh…' => 'Write a message…', 'Shkruani mesazhin tuaj…' => 'Write your message…',
            'Mesazhi u dërgua.' => 'Message sent.', 'Rezervimi u krijua me sukses.' => 'Booking created successfully.',
            'Përzgjidhni datën' => 'Select a date', 'Përzgjidhni orarin' => 'Select a time',
            'Orari i disponueshëm' => 'Available times', 'Nuk ka orare të lira.' => 'There are no available times.',
            'Zgjidhni shërbimin' => 'Choose a service', 'Detajet e rezervimit' => 'Booking details',
            'Konfirmo rezervimin' => 'Confirm booking', 'Data e rezervimit' => 'Booking date',
            'Adresa e shërbimit' => 'Service address', 'Shënime shtesë' => 'Additional notes',
            'Çmimi total' => 'Total price', 'Kodi i rezervimit' => 'Booking code',
            'Mjeshtri u shtua te të preferuarit.' => 'Professional added to favorites.',
            'Hiqe nga të preferuarit' => 'Remove from favorites', 'Shto te të preferuarit' => 'Add to favorites',
            'Aktualisht nuk keni të preferuar.' => 'You don’t have any favorites yet.',
            'Njoftimi për cookies' => 'Cookie notice', 'Cookies dhe privatësia' => 'Cookies and privacy',
            'HOMEFIX përdor cookies të domosdoshme për sesionin dhe sigurinë. Me pranimin e cookies opsionale, ruajmë në mënyrë të enkriptuar preferencat tuaja të kërkimit për t’i përdorur përsëri.' => 'HOMEFIX uses essential cookies for sessions and security. If you accept optional cookies, we securely store your search preferences so you can use them again.',
            'Vetëm të domosdoshmet' => 'Necessary only', 'Prano të gjitha' => 'Accept all',
        ];

        $adminTranslations = [
            'Pasqyra e platformës' => 'Platform dashboard', 'Statistikat kryesore, aprovimet e mjeshtrave dhe aktiviteti i fundit.' => 'Key statistics, professional approvals, and recent activity.',
            'Raportet' => 'Reports', 'Veprime të shpejta' => 'Quick actions', 'Aprovo mjeshtra' => 'Approve professionals',
            'Përdoruesit' => 'Users', 'Kategoritë' => 'Categories', 'Rezervimet mujore' => 'Monthly bookings',
            'Regjistrimet e përdoruesve' => 'User registrations', 'Aktiviteti i fundit' => 'Recent activity',
            'Historiku i plotë' => 'Full history', 'Nuk ka aktivitet ende.' => 'No activity yet.',
            'Përdorues gjithsej' => 'Total users', 'Mjeshtra të aprovuar' => 'Approved professionals',
            'Rezervime gjithsej' => 'Total bookings', 'Vlera e punëve të përfunduara' => 'Completed work value',
            'Mjeshtra në pritje' => 'Professionals pending', 'Vlerësimi mesatar' => 'Average rating',
            'Mesazhe të dërguara' => 'Messages sent', 'Ndryshime në historik' => 'History changes',
            'Menaxhimi i mjeshtrave' => 'Manage professionals', 'Kërkesa për aprovim' => 'Approval requests',
            'Në pritje të aprovimit' => 'Pending approval', 'Nuk ka mjeshtra në pritje.' => 'No professionals are waiting for approval.',
            'Rezervimet e fundit' => 'Recent bookings', 'Rezervimet e përfunduara' => 'Recent bookings',
            'Kodi' => 'Code', 'Nga' => 'From', 'nga' => 'from', 'Nuk ka rezervime ende.' => 'No bookings yet.',
            'Nuk ka rezervime.' => 'No bookings.', 'Nuk ka mjeshtra.' => 'No professionals.',
            'Përdoruesit' => 'Users', 'Perdoruesit' => 'Users',
            'Instalim i prizave dhe çelësave' => 'Outlet and switch installation',
            'Kontroll i panelit elektrik' => 'Electrical panel inspection',
            'Lyerje e dhomës' => 'Room painting', 'Riparim i rrjedhjes së ujit' => 'Water leak repair',
            'Montim i dollapëve prej druri' => 'Wooden cabinet assembly',
            'Instalim i kondicionerit inverter' => 'Inverter air conditioner installation',
            'Mjeshtrit' => 'Professionals', 'Customerët' => 'Customers', 'Klientët' => 'Customers', 'Klientet' => 'Customers', 'Historiku' => 'History',
            'Logjet' => 'Logs', 'Llogaria ime' => 'My account', 'Paneli im' => 'My dashboard',
            'Të gjithë' => 'All', 'Aprovuar' => 'Approved', 'Refuzuar' => 'Rejected', 'Aprovo' => 'Approve',
            'Shiko profilin' => 'View profile', 'Raportet e platformës' => 'Platform reports',
            'Të ardhurat mujore' => 'Monthly revenue', 'Raportet e eksportuara' => 'Exported reports',
            'Shkarko PDF' => 'Download PDF', 'Shkarko Excel' => 'Download Excel', 'Të përfunduara' => 'Completed',
            'Të ardhura totale' => 'Total revenue', 'Shkarko raportin' => 'Download report', 'Fshi raportin' => 'Delete report',
        ];
        $adminTranslations += [
            'Pse HOMEFIX?' => 'Why HOMEFIX?', 'Professional të verifikuar' => 'Verified professionals',
            'Çdo profil kalon një verifikim para se të shfaqet te klientët.' => 'Every profile is reviewed before it is shown to customers.',
            'Vlerësime from klientët' => 'Customer reviews',
            'Reviews shkruhen vetëm from klientët realë pas përfundimit të punës.' => 'Only real customers can leave reviews after a job is completed.',
            'Rezervime të lehta' => 'Easy bookings', 'Zgjidhni orarin e lirë të mjeshtrit dhe merrni konfirmim të shpejtë.' => 'Choose an available time and receive quick confirmation.',
            'Transparency në shërbime' => 'Transparent services', 'Çmime të qarta, pa kosto të fshehura, dhe konfirmim i shkruar.' => 'Clear prices, no hidden costs, and written confirmation.',
            'Komunikimi i drejtpërdrejtë' => 'Direct communication', 'Bisedoni me mjeshtrin brenda platformës, me njoftime për çdo përditësim.' => 'Chat with the professional on the platform and get updates along the way.',
            'Dëshmitë' => 'Testimonials', 'Numri i mjeshtërve' => 'Number of professionals', 'Numri i klientëve' => 'Number of customers',
            'Services të përfunduara' => 'Completed services', 'Mjeshtër të verifikuar' => 'Verified professionals',
            'Elektricist i licencuar' => 'Licensed electrician', 'Piktor i brendshëm dhe fasadash' => 'Interior and facade painter',
            'Hidraulik profesionist' => 'Professional plumber', 'Montues profesional mobiliesh' => 'Professional furniture assembler',
            'Gardëroba dhe krevati u montuan për më pak se dy hours, shumë fort dhe pa asnjë gërvishtje.' => 'The wardrobe and bed were assembled in under two hours, securely and without a single scratch.',
            'Pse HOMEFIX?' => 'Why HOMEFIX?',
            'Professional të verifikuar' => 'Verified professionals', 'Vlerësime reale' => 'Real reviews',
            'Montim i pajisjeve të banjës' => 'Bathroom fixture installation',
            'Montim i plotë i sanitarive: WC, lavaman, kabinë dushi dhe bojler.' => 'Complete bathroom fixture installation: toilet, sink, shower enclosure, and water heater.',
            'Lyerje e një dhome deri në 20 m² me dy shtresa boje.' => 'Painting one room up to 20 m² with two coats of paint.',
            'Lyerje e plotë e apartamentit deri në 70 m².' => 'Full apartment painting up to 70 m².',
            'Lyerje e fasadës' => 'Facade painting', 'Lyerje e fasadës së jashtme me bojë rezistente ndaj motit.' => 'Exterior facade painting with weather-resistant paint.',
            'Suvatim i mureve të brendshme me materiale cilësore.' => 'Interior wall plastering with quality materials.',
            'Vendosje dhe nivelim i pllakave në banjë dhe kuzhinë.' => 'Tile installation and levelling in bathrooms and kitchens.',
            'Montim i rafteve dhe komodës TV' => 'Shelf and TV stand installation', 'Fiksim i sigurt në mur me nivelim lazerik.' => 'Secure wall mounting with laser levelling.',
            'Çdo përvojë' => 'Any experience', 'mjeshtra u gjetën' => 'professionals found',
            'Password duhet të ketë të paktën 8 karaktere, me shkronja dhe numra.' => 'Password must be at least 8 characters and contain letters and numbers.',
            'Our mission është ta bëjmë riparimin e shtëpisë të thjeshtë, transparent dhe të sigurt për çdo familje, dhe t’u japim mjeshtrave të ndershëm klientë të rinj çdo ditë.' => 'Our mission is to make home repairs simple, transparent, and safe for every family, while helping honest professionals find new customers every day.',
            "T'u mundësojmë klientëve të gjejnë, krahasojnë dhe rezervojnë mjeshtra të besueshëm për çdo nevojë të shtëpisë, brenda pak minutash." => 'We help customers find, compare, and book trusted professionals for every home need in just minutes.',
            'Reviews shkruhen vetëm from klientët që kanë përfunduar një punë përmes platformës.' => 'Reviews can only be written by customers who have completed a job through the platform.',
            'Status i punës ndiqet hap pas hapi: në pritje, pranuar, në proces dhe përfunduar.' => 'Track each job step by step: pending, accepted, in progress, and completed.',
            'T’u mundësojmë klientëve të gjejnë, krahasojnë dhe rezervojnë mjeshtra të besueshëm për çdo nevojë të shtëpisë, brenda pak minutash.' => 'We help customers find, compare, and book trusted professionals for every home need in just minutes.',
            'Klientë të regjistruar' => 'Registered customers',
            'Vlerësimet e klientëve realë na ndihmojnë të theksojmë mjeshtrat që punojnë me përkushtim.' => 'Real customer reviews help us highlight professionals who take pride in their work.',
            'Klienti dhe mjeshtri bisedojnë drejtpërdrejt në platformë, me njoftime për çdo ndryshim.' => 'Customers and professionals communicate directly on the platform, with notifications for every update.',
            'Reviews shkruhen vetëm nga klientët që kanë përfunduar një punë përmes platformës.' => 'Reviews can only be written by customers who have completed a job through the platform.',
            'Çdo rezervim merr një kod unik dhe një konfirmim të shkruar që mund ta shkarkoni.' => 'Every booking receives a unique code and written confirmation that you can download.',
            'Status i punës ndiqet hap pas hapi: në pritje, pranuar, në proces dhe përfunduar.' => 'Track each job step by step: pending, accepted, in progress, and completed.',
            'Të dhënat tuaja mbrohen me fjalëkalime të enkriptuara dhe sesione të sigurta.' => 'Your data is protected with encrypted passwords and secure sessions.',
            '26 shërbime aktive nga mjeshtra të aprovuar' => '26 active services from approved professionals',
            'të rinj me kabllo të certifikuara.' => 'new installations with certified cables.',
            'Montim i ndriçimit LED' => 'LED lighting installation', 'Montim i llambave, shiritave LED dhe sensorëve të lëvizjes.' => 'Installation of lamps, LED strips, and motion sensors.',
            'Inspektim i plotë i panelit, automatëve dhe siguresave.' => 'Full inspection of the electrical panel, breakers, and fuses.',
            'Diagnostikimi dhe riparimi i defekteve në rrjetin elektrik.' => 'Diagnosis and repair of electrical network faults.',
            'Riparim i rrjedhjeve në tubacione, rubinet, lavaman dhe WC.' => 'Repair of leaks in pipes, taps, sinks, and toilets.',
            'mjeshtra të aprovuar' => 'approved professionals', 'orë' => 'hours', 'All kategoritë' => 'All categories',
            'Të gjitha kategoritë' => 'All categories', 'Filtroni sipas kategorisë, qytetit, çmimit, vlerësimit, përvojës dhe disponueshmërisë.' => 'Filter by category, city, price, rating, experience, and availability.',
            'Shembuj të shpejtë' => 'Quick examples', 'Më duhet një hidraulik në Prishtinë për rrjedhje uji.' => 'I need a plumber in Prishtina for a water leak.',
            'Pyetje e përgjithshme' => 'General question', 'Pyetje për çmimet' => 'Question about pricing',
            'Problem me një rezervim' => 'Booking issue', 'Tjetër' => 'Other', 'Të paktën 10 karaktere.' => 'At least 10 characters.',
            'Rezervime të ruajtura dhe të ndjekura' => 'Saved and tracked bookings', 'Njoftime për çdo ndryshim statusi' => 'Notifications for every status change',
            'të verifikuar në platformë' => 'verified on the platform',
            'T’u mundësojmë klientëve të gjejnë, krahasojnë dhe rezervojnë mjeshtra të besueshëm për çdo nevojë të shtëpisë, brenda pak minutash.' => 'Help customers find, compare, and book trusted professionals for every home need in minutes.',
            'Customerë të regjistruar' => 'Registered customers', 'Transparencë' => 'Transparency',
            'Çmimet dhe shërbimet shfaqen qartë para rezervimit, pa kosto të fshehura dhe pa befasi.' => 'Prices and services are shown clearly before booking, with no hidden costs or surprises.',
            'Besueshmëri' => 'Reliability', 'Çdo profil mjeshtri shqyrtohet nga ekipi ynë përpara se të bëhet i dukshëm për klientët.' => 'Every professional profile is reviewed by our team before it becomes visible to customers.',
            'Cilësi' => 'Quality', 'Customer reviews realë na ndihmojnë të theksojmë mjeshtrat që punojnë me përkushtim.' => 'Real customer reviews help us highlight professionals who take pride in their work.',
            'Customeri dhe mjeshtri bisedojnë drejtpërdrejt në platformë, me njoftime për çdo ndryshim.' => 'Customers and professionals communicate directly on the platform, with notifications for every update.',
            'Çdo mjeshtër i ri aprovohet nga administratori para se të shfaqet publikisht.' => 'Every new professional is approved by an administrator before appearing publicly.',
            'Reviews shkruhen vetëm nga klientët që kanë përfunduar një punë përmes platformës.' => 'Reviews can only be written by customers who completed a job through the platform.',
            'Shërbimet' => 'Services', 'Të gjitha shërbimet' => 'All services', 'Gjej mjeshtër' => 'Find a professional',
            'Kyçu' => 'Log in', 'Rreth nesh' => 'About us', 'Çdo riparim fillon me mjeshtrin e duhur.' => 'Every repair starts with the right professional.',
            'Riparimet e shtëpisë,' => 'Home repairs,', 'më të lehta se kurrë.' => 'easier than ever.',
            'Çfarë shërbimi ju nevojitet?' => 'What service do you need?', 'Në cilin qytet?' => 'Which city?',
            'Katalogu i shërbimeve' => 'Service catalogue', 'Të gjitha shërbimet për shtëpinë tuaj' => 'All the services your home needs',
            'Instalime elektrike, priza, panele dhe ndriçim i sigurt.' => 'Safe electrical installations, outlets, panels, and lighting.',
            'Lyerje të brendshme dhe të jashtme me përfundim të pastër.' => 'Interior and exterior painting with a clean finish.',
            'Contact us, jemi këtu për' => 'Contact us, we are here to', 'Dërgoni një mesazh' => 'Send us a message',
            'Plotësoni formularin dhe ekipi ynë do t’ju kontaktojë përmes email-it ose telefonit.' => 'Complete the form and our team will contact you by email or phone.',
            'Jeni mjeshtër profesionist?' => 'Are you a professional?', 'Rr. Agim Ramadani, Prishtinë' => 'Agim Ramadani St., Prishtina',
            'E hënë – E shtunë, 08:00 – 18:00' => 'Monday – Saturday, 08:00 – 18:00',
            'Profili u përditësua.' => 'Profile updated.', 'Kërko emër ose email…' => 'Search name or email…',
            'Kërko emër, profesion, qytet…' => 'Search name, profession, or city…',
            'Aprovo profilin' => 'Approve profile', 'Refuzo profilin' => 'Reject profile',
            'Aktivizo' => 'Activate', 'Pezullo' => 'Suspend', 'Shto përdorues' => 'Add user',
            'Krijo përdorues të ri' => 'Create new user', 'Emri *' => 'First name *', 'Mbiemri *' => 'Last name *',
            'Email *' => 'Email *', 'Telefoni' => 'Phone', 'Qyteti' => 'City', 'Roli *' => 'Role *',
            'Fjalëkalimi *' => 'Password *', 'Krijo' => 'Create', 'Ndrysho' => 'Edit', 'Ruaj' => 'Save',
            'Statusi' => 'Status', 'Veprimet' => 'Actions', 'Në pritje' => 'Pending', 'Verifikuar' => 'Verified',
            'Nuk ka të dhëna.' => 'No data available.', 'Shiko të gjitha' => 'View all',
        ];
        $dictionary = $translations + $adminTranslations;
        foreach ($dictionary as $source => $target) {
            $lookup = $source;
            if (str_contains($source, 'Ã') || str_contains($source, 'Â') || str_contains($source, 'â')) {
                $fixedSource = iconv('UTF-8', 'ISO-8859-1//IGNORE', $source);
                if ($fixedSource !== false) {
                    unset($dictionary[$source]);
                    $lookup = $fixedSource;
                }
            }
            if (str_contains($target, 'Ã') || str_contains($target, 'Â') || str_contains($target, 'â')) {
                $fixedTarget = iconv('UTF-8', 'ISO-8859-1//IGNORE', $target);
                if ($fixedTarget !== false) $target = $fixedTarget;
            }
            $dictionary[$lookup] = $target;
        }
        $html = strtr($html, $dictionary);
        $html = preg_replace_callback('/para\s+(\d+)\s+(minutash|minuta|orësh|orë|ditësh|ditë)/iu', static function (array $m): string {
            $unit = mb_strtolower($m[2]);
            $englishUnit = str_starts_with($unit, 'minut') ? ((int) $m[1] === 1 ? 'minute' : 'minutes') : (str_starts_with($unit, 'or') ? ((int) $m[1] === 1 ? 'hour' : 'hours') : ((int) $m[1] === 1 ? 'day' : 'days'));
            return $m[1] . ' ' . $englishUnit . ' ago';
        }, $html) ?? $html;
        return $html;
    }
}

if (!function_exists('t')) {
    function t(string $text, array $parameters = []): string
    {
        $result = Language::isEnglish() ? Language::translateHtml($text) : $text;
        foreach ($parameters as $key => $value) $result = str_replace('{' . $key . '}', (string) $value, $result);
        return $result;
    }
}
if (!function_exists('td')) {
    function td(string $text): string { return t($text); }
}
if (!function_exists('decimal')) {
    function decimal(float $value, int $precision = 1): string
    {
        return number_format($value, $precision, Language::isEnglish() ? '.' : ',', Language::isEnglish() ? ',' : '.');
    }
}
if (!function_exists('tn')) {
    function tn(int $count, string $singular, string $plural): string
    {
        return t($count === 1 ? $singular : $plural, ['n' => $count]);
    }
}

