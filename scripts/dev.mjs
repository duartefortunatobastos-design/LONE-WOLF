import { spawn } from "node:child_process";
import fs from "node:fs";
import net from "node:net";
import path from "node:path";
import { fileURLToPath } from "node:url";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "..");
const localAppData = process.env.LOCALAPPDATA || "";
const portableRoot = path.join(localAppData, "lonewolf-dev");

function existe(candidato) {
  return Boolean(candidato) && (candidato === "php" || fs.existsSync(candidato));
}

function procurarPhpWinget() {
  const packagesDir = path.join(localAppData, "Microsoft", "WinGet", "Packages");
  if (!fs.existsSync(packagesDir)) return null;

  for (const entry of fs.readdirSync(packagesDir, { withFileTypes: true })) {
    if (!entry.isDirectory() || !/^PHP\.PHP\./i.test(entry.name)) continue;
    const phpExe = path.join(packagesDir, entry.name, "php.exe");
    if (fs.existsSync(phpExe)) return phpExe;
  }

  return null;
}

function encontrarPhp() {
  const candidatos = [
    process.env.PHP_PATH,
    process.env.PHP_BIN,
    procurarPhpWinget(),
    path.join(portableRoot, "php", "php.exe"),
    path.resolve(root, "..", "..", "xampp", "php", "php.exe"),
    path.resolve(root, "..", "xampp", "php", "php.exe"),
    "C:\\xampp\\php\\php.exe",
    "C:\\Program Files\\PHP\\php.exe",
    "php",
  ].filter(Boolean);

  for (const candidato of candidatos) {
    if (existe(candidato)) {
      return candidato;
    }
  }

  return candidatos[0] || "php";
}

const php = encontrarPhp();
const host = process.env.DEV_HOST || "localhost";
const port = process.env.DEV_PORT || "8000";
const url = `http://${host}:${port}`;

function portaAberta(porta, alvo = "127.0.0.1") {
  return new Promise((resolve) => {
    const socket = net.createConnection({ port: porta, host: alvo }, () => {
      socket.end();
      resolve(true);
    });

    socket.on("error", () => resolve(false));
    socket.setTimeout(1500, () => {
      socket.destroy();
      resolve(false);
    });
  });
}

function encontrarMysqlStart() {
  const candidatos = [
    path.resolve(root, "..", "..", "xampp", "mysql_start.bat"),
    path.resolve(root, "..", "xampp", "mysql_start.bat"),
    "C:\\xampp\\mysql_start.bat",
  ];

  return candidatos.find((candidato) => fs.existsSync(candidato));
}

function encontrarMariaDbPortable() {
  const basedir = path.join(portableRoot, "mariadb");
  const datadir = path.join(portableRoot, "mariadb-data");
  const config = path.join(portableRoot, "my.ini");
  const exe = [
    path.join(basedir, "bin", "mariadbd.exe"),
    path.join(basedir, "bin", "mysqld.exe"),
  ].find((candidato) => fs.existsSync(candidato));

  if (!exe || !fs.existsSync(datadir)) return null;
  return { exe, basedir, datadir, config };
}

function encontrarClienteMariaDb() {
  const candidatos = [
    path.join(portableRoot, "mariadb", "bin", "mariadb.exe"),
    path.join(portableRoot, "mariadb", "bin", "mysql.exe"),
    "C:\\xampp\\mysql\\bin\\mysql.exe",
  ];

  return candidatos.find((candidato) => fs.existsSync(candidato));
}

async function garantirBaseDados() {
  const cliente = encontrarClienteMariaDb();
  if (!cliente) return;

  await new Promise((resolve) => {
    const child = spawn(
      cliente,
      [
        "-h",
        "127.0.0.1",
        "-P",
        "3306",
        "-u",
        "root",
        "-e",
        "CREATE DATABASE IF NOT EXISTS lonewolf_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;",
      ],
      { stdio: "ignore", shell: false }
    );
    child.on("close", () => resolve());
    child.on("error", () => resolve());
  });
}

async function garantirMysql() {
  if (await portaAberta(3306)) {
    await garantirBaseDados();
    return;
  }

  const portable = encontrarMariaDbPortable();
  if (portable) {
    console.log("MySQL/MariaDB nao detectado. A iniciar instancia local...");
    const args = [
      `--datadir=${portable.datadir}`,
      "--port=3306",
      "--bind-address=127.0.0.1",
    ];
    if (fs.existsSync(portable.config)) {
      args.unshift(`--defaults-file=${portable.config}`);
    }

    spawn(portable.exe, args, {
      detached: true,
      stdio: "ignore",
      shell: false,
    }).unref();
  } else {
    const mysqlStart = encontrarMysqlStart();
    if (!mysqlStart) {
      console.warn("\nAviso: MySQL nao esta a correr na porta 3306.");
      console.warn("Inicia o MySQL para a base de dados funcionar.\n");
      return;
    }

    console.log("MySQL nao detectado. A iniciar via XAMPP...");
    spawn("cmd", ["/c", mysqlStart], { stdio: "ignore", shell: false });
  }

  for (let tentativa = 0; tentativa < 15; tentativa += 1) {
    await new Promise((resolve) => setTimeout(resolve, 1000));
    if (await portaAberta(3306)) {
      console.log("MySQL iniciado com sucesso.\n");
      await garantirBaseDados();
      return;
    }
  }

  console.warn("\nAviso: Nao foi possivel confirmar que o MySQL arrancou.\n");
}

function abrirChrome() {
  if (process.env.DEV_OPEN_BROWSER === "false") return;

  const chromePaths = [
    process.env.CHROME_PATH,
    "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe",
    "C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe",
    path.join(localAppData, "Google", "Chrome", "Application", "chrome.exe"),
  ].filter(Boolean);

  const chrome = chromePaths.find((chromePath) => fs.existsSync(chromePath));

  if (chrome) {
    spawn(chrome, [url], { detached: true, stdio: "ignore", shell: false }).unref();
    return;
  }

  if (process.platform === "win32") {
    spawn("cmd", ["/c", "start", "chrome", url], {
      detached: true,
      stdio: "ignore",
      shell: false,
    }).unref();
    return;
  }

  if (process.platform === "darwin") {
    spawn("open", ["-a", "Google Chrome", url], {
      detached: true,
      stdio: "ignore",
      shell: false,
    }).unref();
  }
}

async function iniciar() {
  await garantirMysql();

  console.log(`A iniciar PHP em ${url}`);
  console.log(`PHP: ${php}`);

  const server = spawn(php, ["-S", `${host}:${port}`], {
    cwd: root,
    stdio: "inherit",
    shell: false,
  });

  server.on("spawn", () => {
    setTimeout(abrirChrome, 800);
  });

  server.on("error", (error) => {
    console.error("\nNao foi possivel iniciar o PHP.");
    console.error(`Caminho esperado: ${php}`);
    console.error(error.message);
    process.exit(1);
  });

  server.on("close", (code) => {
    process.exit(code ?? 0);
  });

  process.on("SIGINT", () => server.kill("SIGINT"));
  process.on("SIGTERM", () => server.kill("SIGTERM"));
}

iniciar();
