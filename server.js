const express = require('express');
const fs = require('fs');
const path = require('path');
const bodyParser = require('body-parser');

const app = express();
const PORT = 3000;
const OFFERS_FOLDER = path.join(__dirname, 'offers');
const SITES_FOLDER = path.join(__dirname, 'sites');

app.use(express.static('public'));
app.use(bodyParser.json());

// Повертаємо список оферів для select
app.get('/api/offers', (req, res) => {
    fs.readdir(OFFERS_FOLDER, (err, files) => {
        if (err) return res.status(500).json({ error: 'Не вдалося отримати список оферів' });
        const offers = files.filter(name => name.endsWith('.php'));
        res.json(offers);
    });
});

// Повертаємо список сайтів (для фронту)
app.get('/api/sites', (req, res) => {
    fs.readdir(SITES_FOLDER, { withFileTypes: true }, (err, items) => {
        if (err) return res.status(500).json({ error: 'Не вдалося отримати список сайтів' });
        const sites = items.filter(item => item.isDirectory()).map(item => item.name);
        res.json(sites);
    });
});

// ОНОВЛЕНО: обробляє всі форми у файлі
function processFormInFile(filePath) {
    let content = fs.readFileSync(filePath, 'utf8');

    // Змінити action у всіх формах, де він є
    content = content.replace(
        /<form([^>]*)action=["'][^"'>]*["']/gi,
        `<form$1action="api/success.php"`
    );

    // Додати action у всі форми, де його немає
    content = content.replace(
        /<form((?![^>]*action=)[^>]*)>/gi,
        `<form$1 action="api/success.php">`
    );

    // Додаємо приховані поля після кожного відкриваючого <form>
    content = content.replace(/<form[^>]*>/gi, match =>
        match +
        '\n<input type="hidden" name="category" value="hair_loss">\n' +
        '<input type="hidden" name="_sub_id_2" value="{sub_id_2}">\n' +
        '<input type="hidden" name="_subid" value="{subid}">'
    );

    fs.writeFileSync(filePath, content, 'utf8');
}

app.post('/api/copy-offer-to-all', (req, res) => {
    const { offer } = req.body;
    if (!offer) {
        return res.status(400).json({ error: 'Вкажіть офер!' });
    }
    const sourcePath = path.join(OFFERS_FOLDER, offer);

    if (!fs.existsSync(sourcePath)) {
        return res.status(400).json({ error: 'Файл офера не знайдено!' });
    }

    fs.readdir(SITES_FOLDER, { withFileTypes: true }, (err, items) => {
        if (err) return res.status(500).json({ error: 'Не вдалося отримати список сайтів!' });

        const siteDirs = items.filter(item => item.isDirectory()).map(item => item.name);
        let copied = 0, processed = 0, failed = [];

        siteDirs.forEach(siteDir => {
            const apiDir = path.join(SITES_FOLDER, siteDir, 'api');
            const destPath = path.join(apiDir, 'success.php');
            try {
                // Створити папку api, якщо її нема
                if (!fs.existsSync(apiDir)) {
                    fs.mkdirSync(apiDir, { recursive: true });
                }
                fs.copyFileSync(sourcePath, destPath);
                copied++;

                // Шукаємо index.html або index.php
                const indexHtml = path.join(SITES_FOLDER, siteDir, 'index.html');
                const indexPhp = path.join(SITES_FOLDER, siteDir, 'index.php');
                if (fs.existsSync(indexHtml)) {
                    processFormInFile(indexHtml);
                    processed++;
                } else if (fs.existsSync(indexPhp)) {
                    processFormInFile(indexPhp);
                    processed++;
                }
            } catch (e) {
                failed.push(siteDir);
            }
        });

        let msg = `Файл успішно скопійовано у ${copied} сайт(ів) у папку api!`;
        msg += `\nФорми у index.html/index.php оброблено у ${processed} сайт(ів).`;
        if (failed.length > 0) {
            msg += `\nПомилка у: ${failed.join(', ')}`;
        }
        res.json({ message: msg });
    });
});

app.listen(PORT, () => console.log(`Server running at http://localhost:${PORT}`));