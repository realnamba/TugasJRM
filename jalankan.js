const { spawn } = require("child_process");
const path = require("path");

const akar = __dirname;
const php = spawn("php", ["-S", "127.0.0.1:8787", "-t", akar], {
    cwd: akar,
    stdio: "inherit",
    windowsHide: true
});
const uas = spawn(process.execPath, ["server.js"], {
    cwd: path.join(akar, "Tugas UAS"),
    stdio: "inherit",
    windowsHide: true,
    env: Object.assign({}, process.env, { PORT: "3000" })
});

function hentikan() {
    if (php && !php.killed) php.kill();
    if (uas && !uas.killed) uas.kill();
}

process.on("SIGINT", () => {
    hentikan();
    process.exit();
});
process.on("SIGTERM", () => {
    hentikan();
    process.exit();
});
process.on("exit", hentikan);

setTimeout(() => {
    spawn("cmd", ["/c", "start", "", "http://127.0.0.1:8787/"], {
        detached: true,
        stdio: "ignore",
        windowsHide: true
    }).unref();
}, 700);
