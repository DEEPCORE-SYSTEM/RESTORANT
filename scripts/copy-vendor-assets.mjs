import { cpSync, mkdirSync, readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

const root = process.cwd();
const out = resolve(root, 'public/vendor');

function copyFile(srcRel, destRel) {
    const src = resolve(root, srcRel);
    const dest = resolve(out, destRel);
    mkdirSync(dirname(dest), { recursive: true });
    cpSync(src, dest);
}

function copyDir(srcRel, destRel) {
    const src = resolve(root, srcRel);
    const dest = resolve(out, destRel);
    mkdirSync(dest, { recursive: true });
    cpSync(src, dest, { recursive: true });
}

// jQuery, Bootstrap 4.6, AdminLTE 3.2, Select2, SweetAlert2, ApexCharts
copyFile('node_modules/jquery/dist/jquery.min.js', 'jquery/jquery.min.js');
copyFile('node_modules/bootstrap/dist/js/bootstrap.bundle.min.js', 'bootstrap/bootstrap.bundle.min.js');
copyFile('node_modules/admin-lte/dist/css/adminlte.min.css', 'adminlte3/adminlte.min.css');
copyFile('node_modules/admin-lte/dist/js/adminlte.min.js', 'adminlte3/adminlte.min.js');
copyFile('node_modules/select2/dist/css/select2.min.css', 'select2/select2.min.css');
copyFile('node_modules/select2/dist/js/select2.min.js', 'select2/select2.min.js');
copyFile('node_modules/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css', 'select2/select2-bootstrap4.min.css');
copyFile('node_modules/sweetalert2/dist/sweetalert2.all.min.js', 'sweetalert2/sweetalert2.all.min.js');
copyFile('node_modules/apexcharts/dist/apexcharts.min.js', 'apexcharts/apexcharts.min.js');

// FontAwesome 6.4 (CSS + webfonts)
copyFile('node_modules/@fortawesome/fontawesome-free/css/all.min.css', 'fontawesome/css/all.min.css');
copyDir('node_modules/@fortawesome/fontawesome-free/webfonts', 'fontawesome/webfonts');

// Inter font (weights 400..900, local woff2/woff)
const interDir = resolve(out, 'inter');
mkdirSync(interDir, { recursive: true });
const weights = ['400', '500', '600', '700', '800', '900'];
let interCss = '';
for (const weight of weights) {
    const cssPath = resolve(root, `node_modules/@fontsource/inter/${weight}.css`);
    if (existsSync(cssPath)) {
        interCss += readFileSync(cssPath, 'utf8') + '\n';
    }
}
writeFileSync(resolve(interDir, 'inter.css'), interCss, 'utf8');
copyDir('node_modules/@fontsource/inter/files', 'inter/files');

console.log('Vendor assets copied cleanly to public/vendor');
