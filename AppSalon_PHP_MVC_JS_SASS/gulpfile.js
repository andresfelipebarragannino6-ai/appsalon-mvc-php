import path from 'path'
import fs from 'fs'
import { glob } from 'glob'
import { src, dest, watch, series } from 'gulp'
import * as dartSass from 'sass'
import gulpSass from 'gulp-sass'
import terser from 'gulp-terser'
import sharp from 'sharp'

const sass = gulpSass(dartSass)

const paths = {
    scss: 'src/scss/**/*.scss',
    js: 'src/js/**/*.js',
    imagenes: 'src/img/**/*.{png,jpg,jpeg,svg}'
}

// Compila el SASS a ./public/build/css (las fuentes locales se referencian desde _fuentes.scss)
export function css() {
    return src(paths.scss, {sourcemaps: true})
        .pipe( sass({
            outputStyle: 'compressed'
        }).on('error', sass.logError) )
        .pipe( dest('./public/build/css', {sourcemaps: '.'}) );
}

// Minifica el JavaScript propio a ./public/build/js
export function js() {
    return src(paths.js)
      .pipe(terser())
      .pipe(dest('./public/build/js'))
}

// Copia las librerías de terceros a archivos locales (en lugar de usar un CDN)
// SweetAlert2 "all" incluye su propio CSS dentro del JS
export function librerias() {
    return src('node_modules/sweetalert2/dist/sweetalert2.all.min.js', {encoding: false})
        .pipe(dest('./public/build/js/vendor'))
}

// Copia la tipografía Poppins (los pesos que usa el proyecto) para servirla desde ./public/build/fonts
export function fuentes() {
    return src('node_modules/@fontsource/poppins/files/poppins-latin-{300,400,700,900}-normal.woff2', {encoding: false})
        .pipe(dest('./public/build/fonts'))
}

export async function imagenes() {
    const srcDir = './src/img';
    const buildDir = './public/build/img';
    const images = await glob('./src/img/**/*', { nodir: true })

    await Promise.all(images.map(file => {
        const relativePath = path.relative(srcDir, path.dirname(file));
        const outputSubDir = path.join(buildDir, relativePath);
        return procesarImagenes(file, outputSubDir);
    }));
}

async function procesarImagenes(file, outputSubDir) {
    if (!fs.existsSync(outputSubDir)) {
        fs.mkdirSync(outputSubDir, { recursive: true })
    }
    const baseName = path.basename(file, path.extname(file))
    const extName = path.extname(file)
    const outputFile = path.join(outputSubDir, `${baseName}${extName}`);

    if (extName.toLowerCase() === '.svg') {
        // Si es un SVG, se copia tal cual al directorio de salida
        fs.copyFileSync(file, outputFile);
    } else {
        // Para los demás formatos se procesan con sharp
        const outputFileWebp = path.join(outputSubDir, `${baseName}.webp`);
        const outputFileAvif = path.join(outputSubDir, `${baseName}.avif`);
        const options = { quality: 80 };

        // La imagen original conserva su formato (un .png sigue siendo png)
        const original = sharp(file);
        const formato = extName.toLowerCase() === '.png' ? original.png() : original.jpeg(options);

        await Promise.all([
            formato.toFile(outputFile),
            sharp(file).webp(options).toFile(outputFileWebp),
            sharp(file).avif().toFile(outputFileAvif)
        ]);
    }
}

export function dev() {
    watch( paths.scss, css );
    watch( paths.js, js );
    watch( paths.imagenes, imagenes )
}

// Build: genera todo lo que sirve el sitio desde ./public/build, una sola vez y sin quedarse escuchando cambios
export const build = series( js, css, librerias, fuentes, imagenes )

export default series( build, dev )
