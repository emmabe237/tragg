<?php
/**
 * Bible Quotes Page
 * Church Digital Library System
 * Displays inspirational Bible quotes with blue/red/white theme
 */

require_once 'includes/db.php';

$pageTitle = 'Bible';

// Bible books with chapters
$bibleBooks = [
    'Genesis' => 50, 'Exodus' => 40, 'Leviticus' => 27, 'Numbers' => 36, 'Deuteronomy' => 34,
    'Joshua' => 24, 'Judges' => 21, 'Ruth' => 4, '1 Samuel' => 31, '2 Samuel' => 24,
    '1 Kings' => 22, '2 Kings' => 25, '1 Chronicles' => 29, '2 Chronicles' => 36, 'Ezra' => 10,
    'Nehemiah' => 13, 'Esther' => 10, 'Job' => 42, 'Psalm' => 150, 'Proverbs' => 31,
    'Ecclesiastes' => 12, 'Song of Solomon' => 8, 'Isaiah' => 66, 'Jeremiah' => 52, 'Lamentations' => 5,
    'Ezekiel' => 48, 'Daniel' => 12, 'Hosea' => 14, 'Joel' => 3, 'Amos' => 9,
    'Obadiah' => 1, 'Jonah' => 4, 'Micah' => 7, 'Nahum' => 3, 'Habakkuk' => 3,
    'Zephaniah' => 3, 'Haggai' => 2, 'Zechariah' => 14, 'Malachi' => 4,
    'Matthew' => 28, 'Mark' => 16, 'Luke' => 24, 'John' => 21, 'Acts' => 28,
    'Romans' => 16, '1 Corinthians' => 16, '2 Corinthians' => 13, 'Galatians' => 6, 'Ephesians' => 6,
    'Philippians' => 4, 'Colossians' => 4, '1 Thessalonians' => 5, '2 Thessalonians' => 3, '1 Timothy' => 6,
    '2 Timothy' => 4, 'Titus' => 3, 'Philemon' => 1, 'Hebrews' => 13, 'James' => 5,
    '1 Peter' => 5, '2 Peter' => 3, '1 John' => 5, '2 John' => 1, '3 John' => 1, 'Jude' => 1, 'Revelation' => 22
];

// Old Testament books
$oldTestament = ['Genesis', 'Exodus', 'Leviticus', 'Numbers', 'Deuteronomy', 'Joshua', 'Judges', 'Ruth', '1 Samuel', '2 Samuel', '1 Kings', '2 Kings', '1 Chronicles', '2 Chronicles', 'Ezra', 'Nehemiah', 'Esther', 'Job', 'Psalm', 'Proverbs', 'Ecclesiastes', 'Song of Solomon', 'Isaiah', 'Jeremiah', 'Lamentations', 'Ezekiel', 'Daniel', 'Hosea', 'Joel', 'Amos', 'Obadiah', 'Jonah', 'Micah', 'Nahum', 'Habakkuk', 'Zephaniah', 'Haggai', 'Zechariah', 'Malachi'];

// New Testament books
$newTestament = ['Matthew', 'Mark', 'Luke', 'John', 'Acts', 'Romans', '1 Corinthians', '2 Corinthians', 'Galatians', 'Ephesians', 'Philippians', 'Colossians', '1 Thessalonians', '2 Thessalonians', '1 Timothy', '2 Timothy', 'Titus', 'Philemon', 'Hebrews', 'James', '1 Peter', '2 Peter', '1 John', '2 John', '3 John', 'Jude', 'Revelation'];

// Offline Bible quotes
$offlineQuotes = [
    ['verse' => 'John 3:16', 'text' => 'For God so loved the world that he gave his one and only Son, that whoever believes in him shall not perish but have eternal life.', 'category' => 'Love'],
    ['verse' => 'Psalm 23:1', 'text' => 'The Lord is my shepherd, I shall not be in want.', 'category' => 'Peace'],
    ['verse' => 'Proverbs 3:5-6', 'text' => 'Trust in the Lord with all your heart and lean not on your own understanding; in all your ways acknowledge him, and he will make your paths straight.', 'category' => 'Trust'],
    ['verse' => 'Philippians 4:13', 'text' => 'I can do all things through Christ who strengthens me.', 'category' => 'Strength'],
    ['verse' => 'Isaiah 40:31', 'text' => 'But they who wait for the Lord shall renew their strength; they shall mount up with wings as eagles; they shall run, and not be weary; and they shall walk, and not faint.', 'category' => 'Hope'],
    ['verse' => 'Romans 8:28', 'text' => 'And we know that in all things God works for the good of those who love him, who have been called according to his purpose.', 'category' => 'Faith'],
    ['verse' => 'Matthew 11:28', 'text' => 'Come to me, all you who are weary and burdened, and I will give you rest.', 'category' => 'Rest'],
    ['verse' => '2 Corinthians 5:17', 'text' => 'Therefore, if anyone is in Christ, the new creation has come: The old has gone, the new is here!', 'category' => 'New Life'],
    ['verse' => '1 Corinthians 13:4-5', 'text' => 'Love is patient, love is kind. It does not envy, it does not boast, it is not proud. It does not dishonor others, it is not self-seeking, it is not easily angered, it keeps no record of wrongs.', 'category' => 'Love'],
    ['verse' => 'Psalm 46:1', 'text' => 'God is our refuge and strength, an ever-present help in trouble.', 'category' => 'Protection'],
    ['verse' => 'Joshua 1:9', 'text' => 'Have I not commanded you? Be strong and courageous. Do not be afraid; do not be discouraged, for the Lord your God will be with you wherever you go.', 'category' => 'Courage'],
    ['verse' => 'Romans 12:12', 'text' => 'Be joyful in hope, patient in affliction, faithful in prayer.', 'category' => 'Hope'],
    ['verse' => 'Matthew 6:33', 'text' => 'But seek first his kingdom and his righteousness, and all these things will be given to you as well.', 'category' => 'Priorities'],
    ['verse' => '1 Peter 5:7', 'text' => 'Cast all your anxiety on him because he cares for you.', 'category' => 'Peace'],
    ['verse' => 'Hebrews 11:1', 'text' => 'Now faith is confidence in what we hope for and assurance about what we do not see.', 'category' => 'Faith'],
    ['verse' => 'Genesis 1:1', 'text' => 'In the beginning God created the heavens and the earth.', 'category' => 'Creation'],
    ['verse' => 'Exodus 14:14', 'text' => 'The Lord will fight for you; you need only to be still.', 'category' => 'Peace'],
    ['verse' => 'Deuteronomy 31:6', 'text' => 'Be strong and courageous. Do not be afraid or terrified because of them, for the Lord your God goes with you; he will never leave you nor forsake you.', 'category' => 'Courage'],
    ['verse' => '1 Samuel 16:7', 'text' => 'The Lord does not look at the things people look at. People look at the outward appearance, but the Lord looks at the heart.', 'category' => 'Heart'],
    ['verse' => '2 Samuel 22:31', 'text' => 'As for God, his way is perfect: The Lord\'s word is flawless; he shields all who take refuge in him.', 'category' => 'Protection']
];

// Get 2 random quotes for initial display
$randomKeys = array_rand($offlineQuotes, 2);
$featuredQuotes = [$offlineQuotes[$randomKeys[0]], $offlineQuotes[$randomKeys[1]]];

$extraCSS = '<style>
.bible-quotes-page { 
    max-width: 1000px; 
    margin: 0 auto; 
    padding: 1rem;
}
/* Bible Reader Styles */
.bible-reader { 
    background: linear-gradient(135deg, #1a237e 0%, #0d47a1 50%, #1565c0 100%); 
    border-radius: 16px; 
    padding: 1.5rem; 
    margin-bottom: 2rem; 
    box-shadow: 0 8px 32px rgba(26, 35, 126, 0.3);
}
.bible-reader h3 { 
    margin-bottom: 1rem; 
    color: #ffffff; 
    display: flex; 
    align-items: center; 
    gap: 0.5rem;
    font-size: 1.4rem;
    font-weight: 600;
}
.bible-reader h3 i { color: #ff6b6b; }
.bible-selector { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem; }
.bible-selector select { 
    flex: 1; 
    min-width: 120px; 
    padding: 0.6rem; 
    border: 2px solid rgba(255,255,255,0.3); 
    border-radius: 8px; 
    font-size: 0.9rem; 
    background: rgba(255,255,255,0.95); 
    color: #1a237e; 
    cursor: pointer; 
}
.bible-selector select:focus { outline: none; border-color: #ff6b6b; }
.btn-read { 
    padding: 0.6rem 1.2rem; 
    background: linear-gradient(135deg, #c62828 0%, #d32f2f 100%); 
    color: white; 
    border: none; 
    border-radius: 8px; 
    font-size: 0.9rem; 
    cursor: pointer; 
    display: flex; 
    align-items: center; 
    gap: 0.5rem;
    font-weight: 600;
    transition: transform 0.2s, box-shadow 0.2s;
}
.btn-read:hover { 
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(198, 40, 40, 0.4);
}
.bible-content { 
    margin-top: 1.5rem; 
    padding: 1.5rem; 
    background: rgba(255,255,255,0.95); 
    border-radius: 12px; 
    max-height: 400px; 
    overflow-y: auto;
}
.bible-content .verse-text { padding: 0.6rem 0; border-bottom: 1px solid #e0e0e0; line-height: 1.6; color: #1a237e; }
.bible-content .verse-text:last-child { border-bottom: none; }
.bible-content .verse-number { color: #c62828; font-weight: 700; margin-right: 0.5rem; }
.bible-content .chapter-title { font-size: 1.2rem; font-weight: 700; color: #1a237e; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #c62828; }
.bible-loading { text-align: center; padding: 2rem; color: #ffffff; }
.bible-error { text-align: center; padding: 1.5rem; background: rgba(244, 67, 54, 0.2); border-radius: 8px; color: #ff8a80; }

/* Book Lists - Vertical Layout */
.testament-section {
    background: rgba(255,255,255,0.95);
    border-radius: 12px;
    padding: 1rem;
    margin-bottom: 1rem;
}
.testament-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1a237e;
    margin-bottom: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 3px solid #c62828;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.testament-title i { color: #c62828; }
.books-list { 
    display: flex; 
    flex-wrap: wrap; 
    gap: 0.4rem; 
}
.books-list button { 
    padding: 0.4rem 0.7rem; 
    margin: 0.2rem; 
    border: 2px solid #1a237e; 
    border-radius: 6px; 
    background: transparent; 
    color: #1a237e; 
    cursor: pointer; 
    font-size: 0.75rem; 
    font-weight: 500;
    transition: all 0.2s ease; 
}
.books-list button:hover { 
    background: #1a237e; 
    color: white; 
}
.books-list button.selected { 
    background: #c62828; 
    color: white; 
    border-color: #c62828; 
}

/* Quote Cards - Featured */
.quotes-section { margin-top: 2rem; }
.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1a237e;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.section-title i { color: #c62828; }

.quotes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.quote-card {
    background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #3949ab 100%);
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 8px 24px rgba(26, 35, 126, 0.25);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    overflow: hidden;
}
.quote-card::before {
    position: absolute;
    top: -10px;
    left: 10px;
    font-size: 80px;
    color: rgba(255,255,255,0.1);
    font-family: Georgia, serif;
}
.quote-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 32px rgba(26, 35, 126, 0.35);
}
.quote-verse {
    font-size: 1.1rem;
    font-weight: 700;
    color: #ff6b6b;
    margin-bottom: 0.75rem;
}
.quote-text {
    font-size: 1rem;
    line-height: 1.7;
    color: #ffffff;
    font-style: italic;
}
.quote-category {
    display: inline-block;
    margin-top: 1rem;
    padding: 0.3rem 0.8rem;
    background: rgba(255,255,255,0.2);
    color: #ffffff;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

/* Category Filter */
.category-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: linear-gradient(135deg, #c62828 0%, #d32f2f 100%);
    border-radius: 12px;
}
.category-filter button {
    padding: 0.5rem 1rem;
    border: 2px solid rgba(255,255,255,0.5);
    border-radius: 20px;
    background: transparent;
    color: white;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 500;
    transition: all 0.2s ease;
}
.category-filter button:hover {
    background: rgba(255,255,255,0.2);
    border-color: white;
}
.category-filter button.active {
    background: white;
    color: #c62828;
    border-color: white;
}

/* Online Section */
.online-section {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 3px solid #1a237e;
}
.online-section h2 {
    color: #1a237e;
    margin-bottom: 1rem;
}
.refresh-btn { 
    padding: 0.75rem 1.5rem; 
    background: linear-gradient(135deg, #1a237e 0%, #283593 100%); 
    color: white; 
    border: none; 
    border-radius: 8px; 
    cursor: pointer; 
    display: inline-flex; 
    align-items: center; 
    gap: 0.5rem;
    font-weight: 600;
    transition: all 0.2s;
}
.refresh-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(26, 35, 126, 0.3);
}

@keyframes spin { to { transform: rotate(360deg); } }
.refresh-btn.loading i { animation: spin 1s linear infinite; }

@media (max-width: 768px) {
    .bible-selector { flex-direction: column; }
    .bible-selector select { width: 100%; }
    .btn-read { width: 100%; justify-content: center; }
    .quotes-grid { grid-template-columns: 1fr; }
    .books-list { justify-content: center; }
}
</style>';

include 'includes/header.php';
?>

<div class="bible-quotes-page">
    <!-- Bible Reader Section -->
    <div class="bible-reader">
        <h3><i class="fas fa-book-open"></i> Read the Bible</h3>
        
        <div class="bible-selector">
            <select id="testamentSelect" onchange="filterBooks()">
                <option value="">All Books</option>
                <option value="old">Old Testament</option>
                <option value="new">New Testament</option>
            </select>
            
            <select id="bookSelect" onchange="updateChapters()">
                <option value="">Select Book</option>
                <?php foreach ($bibleBooks as $book => $chapters): ?>
                <option value="<?php echo $book; ?>" data-chapters="<?php echo $chapters; ?>" data-testament="<?php echo in_array($book, $oldTestament) ? 'old' : 'new'; ?>"><?php echo $book; ?></option>
                <?php endforeach; ?>
            </select>
            
            <select id="chapterSelect" onchange="updateVerses()">
                <option value="">Chapter</option>
            </select>
            
            <select id="verseSelect">
                <option value="">Verse (Optional)</option>
            </select>
            
            <button class="btn-read" onclick="readVerse()">
                <i class="fas fa-search"></i> Read Verse
            </button>
        </div>
        
        <div id="bibleContent" class="bible-content" style="display: none;"></div>
    </div>

    

    <!-- Featured Quotes Section -->
    <div class="quotes-section">
        <div class="section-title">
            <i class="fas fa-quote-left"></i> Inspirational Quotes
        </div>
        
        <div class="quotes-grid" id="quotesGrid">
            <?php foreach ($featuredQuotes as $quote): ?>
            <div class="quote-card" data-category="<?php echo htmlspecialchars($quote['category']); ?>">
                <div class="quote-verse"><?php echo htmlspecialchars($quote['verse']); ?></div>
                <div class="quote-text">"<?php echo htmlspecialchars($quote['text']); ?>"</div>
                <span class="quote-category"><?php echo htmlspecialchars($quote['category']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Online Bible Quotes Section (Hidden) -->
    <div class="online-section" style="display: none;">
        <h2><i class="fas fa-globe"></i> More Inspirational Quotes</h2>
        
        
        <button class="refresh-btn" id="refreshOnlineQuotes" onclick="fetchOnlineQuotes()">
            <i class="fas fa-sync-alt"></i> Get New Quote
        </button>
        
        <div id="onlineQuoteContainer" style="margin-top: 1.5rem;"></div>
    </div>
</div>

<script>
const bibleBooks = <?php echo json_encode($bibleBooks); ?>;
const offlineQuotes = <?php echo json_encode($offlineQuotes); ?>;

function filterBooks() {
    const testament = document.getElementById('testamentSelect').value;
    const bookSelect = document.getElementById('bookSelect');
    const options = bookSelect.querySelectorAll('option');
    
    options.forEach(option => {
        if (option.value === '') return; // Skip the "Select Book" option
        const optionTestament = option.getAttribute('data-testament');
        if (testament === '' || optionTestament === testament) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    });
    
    // Reset chapter and verse selections
    document.getElementById('chapterSelect').innerHTML = '<option value="">Chapter</option>';
    document.getElementById('verseSelect').innerHTML = '<option value="">Verse (Optional)</option>';
    document.getElementById('bibleContent').style.display = 'none';
}

function selectBook(book) {
    document.getElementById('bookSelect').value = book;
    updateChapters();
    document.querySelectorAll('.book-btn').forEach(btn => btn.classList.remove('selected'));
    document.querySelectorAll('.book-btn[data-book="' + book + '"]').forEach(btn => btn.classList.add('selected'));
}

function updateChapters() {
    const bookSelect = document.getElementById('bookSelect');
    const chapterSelect = document.getElementById('chapterSelect');
    const selectedOption = bookSelect.options[bookSelect.selectedIndex];
    const chapters = selectedOption ? parseInt(selectedOption.getAttribute('data-chapters')) : 0;
    
    chapterSelect.innerHTML = '<option value="">Chapter</option>';
    for (let i = 1; i <= chapters; i++) {
        chapterSelect.innerHTML += '<option value="' + i + '">' + i + '</option>';
    }
    document.getElementById('verseSelect').innerHTML = '<option value="">Verse (Optional)</option>';
    document.getElementById('bibleContent').style.display = 'none';
}

function updateVerses() {
    const verseSelect = document.getElementById('verseSelect');
    verseSelect.innerHTML = '<option value="">All Verses</option>';
    for (let i = 1; i <= 40; i++) {
        verseSelect.innerHTML += '<option value="' + i + '">' + i + '</option>';
    }
}

function readVerse() {
    const book = document.getElementById('bookSelect').value;
    const chapter = document.getElementById('chapterSelect').value;
    const verse = document.getElementById('verseSelect').value;
    const contentDiv = document.getElementById('bibleContent');
    
    if (!book || !chapter) {
        contentDiv.style.display = 'block';
        contentDiv.innerHTML = '<div class="bible-error">⚠️ Please select a book and chapter to read.</div>';
        return;
    }
    
    contentDiv.style.display = 'block';
    contentDiv.innerHTML = '<div class="bible-loading"><i class="fas fa-spinner fa-spin"></i> ⏳ Loading ' + book + ' ' + chapter + '...</div>';
    
    fetch('https://bible-api.com/' + encodeURIComponent(book + ' ' + chapter + (verse ? ':' + verse : '')))
    .then(response => response.json())
    .then(data => {
        if (data.verses) {
            let html = '<div class="chapter-title">' + book + ' ' + chapter + '</div>';
            data.verses.forEach(v => {
                html += '<div class="verse-text"><span class="verse-number">' + v.verse + '</span>' + v.text + '</div>';
            });
            contentDiv.innerHTML = html;
        } else if (data.error) {
            contentDiv.innerHTML = '<div class="bible-error">⚠️ ' + data.error + '</div>';
        }
    })
    .catch(error => {
        contentDiv.innerHTML = '<div class="bible-error"><i class="fas fa-exclamation-circle"></i> Unable to load. Please check your internet connection.</div>';
    });
}

function filterByCategory(category, btn) {
    document.querySelectorAll('.category-filter button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    const grid = document.getElementById('quotesGrid');
    
    if (category === 'all') {
        // Show 2 random quotes
        const shuffled = [...offlineQuotes].sort(() => 0.5 - Math.random());
        const selected = shuffled.slice(0, 2);
        renderQuotes(selected);
    } else {
        // Filter by category
        const filtered = offlineQuotes.filter(q => q.category === category);
        renderQuotes(filtered);
    }
}

function renderQuotes(quotes) {
    const grid = document.getElementById('quotesGrid');
    if (quotes.length === 0) {
        grid.innerHTML = '<p style="color: #666; text-align: center;">No quotes found in this category.</p>';
        return;
    }
    grid.innerHTML = quotes.map(q => `
        <div class="quote-card" data-category="${q.category}">
            <div class="quote-verse">📖 ${q.verse}</div>
            <div class="quote-text">"${q.text}"</div>
            <span class="quote-category">${q.category}</span>
        </div>
    `).join('');
}

async function fetchOnlineQuotes() {
    const container = document.getElementById('onlineQuoteContainer');
    const btn = document.getElementById('refreshOnlineQuotes');
    
    btn.classList.add('loading');
    btn.innerHTML = '<i class="fas fa-sync-alt"></i> Loading...';
    container.innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #1a237e;"></i><p>Fetching inspirational quote...</p></div>';
    
    try {
        const response = await fetch('https://beta.ourmanna.com/api/v1/plugin/');
        if (!response.ok) throw new Error('API request failed');
        
        const data = await response.json();
        if (data && data.verse) {
            const q = data.verse.details;
            container.innerHTML = `
                <div class="quote-card">
                    <div class="quote-verse">📖 ${q.reference}</div>
                    <div class="quote-text">"${q.text}"</div>
                    <span class="quote-category">Online</span>
                </div>
            `;
        }
    } catch (error) {
        const shuffled = [...offlineQuotes].sort(() => 0.5 - Math.random());
        container.innerHTML = `
            <div class="quote-card">
                <div class="quote-verse">📖 ${shuffled[0].verse}</div>
                <div class="quote-text">"${shuffled[0].text}"</div>
                <span class="quote-category">Featured</span>
            </div>
            
        `;
    } finally {
        btn.classList.remove('loading');
        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Get New Quote';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
