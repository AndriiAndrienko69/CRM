const fs = require('fs');

function addOrReplaceCost(destPath, cost) {
  let phpContent = fs.readFileSync(destPath, 'utf8');
  if (phpContent.match(/const\s+COST\s*=\s*[^;]+;/)) {
    phpContent = phpContent.replace(/const\s+COST\s*=\s*[^;]+;/, `const COST = ${cost};`);
  } else {
    phpContent = `const COST = ${cost};\n` + phpContent;
  }
  fs.writeFileSync(destPath, phpContent, 'utf8');
}

module.exports = { addOrReplaceCost };
