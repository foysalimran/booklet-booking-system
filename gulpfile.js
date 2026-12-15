// Load plugins
const gulp = require("gulp");
const notify = require("gulp-notify");
const clean = require("gulp-clean");
const zip = require("gulp-zip");
const fs = require("fs");
const package = require("./package.json");

// Plugin details
const SLUG = "booklet-booking-system";
const MAIN_FILE = "booklet-booking-system.php";

// Error handler
const onError = function (err) {
  notify.onError({
    title: "Gulp",
    subtitle: "Failure!",
    message: "Error: <%= error.message %>",
    sound: "Basso",
  })(err);
  this.emit("end");
};

// The zip is named after package.json's version, so refuse to build when it
// has drifted from the version in the plugin header or the readme Stable tag.
gulp.task("check-version", function (done) {
  const header = fs.readFileSync(MAIN_FILE, "utf8").match(/^\s*\*?\s*Version:\s*(\S+)/m);
  const stable = fs.readFileSync("readme.txt", "utf8").match(/^Stable tag:\s*(\S+)/m);
  const version = header ? header[1] : null;
  const stableTag = stable ? stable[1] : null;

  if (version !== package.version || stableTag !== package.version) {
    done(
      new Error(
        `package.json version (${package.version}) must match the ${MAIN_FILE} header (${version}) and the readme Stable tag (${stableTag}).`,
      ),
    );
    return;
  }
  done();
});

// Generate the .pot file with `wp i18n make-pot` (WP-CLI), the same tool the
// WordPress.org translation system uses.
gulp.task("makepot", function (done) {
  const { execFileSync } = require("node:child_process");

  try {
    execFileSync(
      "wp",
      [
        "i18n",
        "make-pot",
        ".",
        `languages/${SLUG}.pot`,
        `--slug=${SLUG}`,
        `--domain=${SLUG}`,
        "--exclude=node_modules,build,vendor",
      ],
      { stdio: "inherit" },
    );
    done();
  } catch (error) {
    onError.call({ emit: () => {} }, error);
    done(error);
  }
});

// Clean zip and build directories
gulp.task("clean-zip", function () {
  return gulp
    .src("./*.zip", {
      read: false,
      allowEmpty: true,
    })
    .pipe(clean());
});

gulp.task("clean-build", function () {
  return gulp
    .src("./build", {
      read: false,
      allowEmpty: true,
    })
    .pipe(clean());
});

// Copy files to build directory. Dotfiles and dot-folders (.git,
// .wordpress-org, .gitignore) are never matched by these globs.
gulp.task("copy", function () {
  return gulp
    .src([
      "./**/*.*",
      "!./build/**",
      "!./node_modules/**",
      "!./**/*.zip",
      "!./**/*.map",
      "!./**/.DS_Store",
      "!./gulpfile.js",
      "!./package.json",
      "!./package-lock.json",
      "!./yarn.lock",
      "!./composer.json",
      "!./composer.lock",
      "!./phpcs.xml",
      "!./phpcs.xml.dist",
    ])
    .pipe(gulp.dest(`build/${SLUG}/`));
});

// Create a zip file
gulp.task("make-zip", function () {
  return gulp
    .src("./build/**/*.*")
    .pipe(zip(`${SLUG}-v${package.version}.zip`))
    .pipe(gulp.dest("./"));
});

// Export tasks
exports.default = gulp.series(
  "check-version",
  "clean-zip",
  "clean-build",
  "makepot",
  "copy",
  "make-zip",
);
exports.makepot = gulp.series("makepot");
