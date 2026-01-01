const http = require('http');
const fs = require('fs');
const path = require('path');
const url = require('url');
const { StringDecoder } = require('string_decoder');

const PORT = 3000;
const UPLOAD_DIR = 'uploads';

if (!fs.existsSync(UPLOAD_DIR)) {
    fs.mkdirSync(UPLOAD_DIR, { recursive: true });
}

function getCurrentTime() {
    const now = new Date();
    
    const timezones = {
        local: {
            name: 'Local',
            time: now.toLocaleString('ar-SA', { timeZone: 'Asia/Riyadh' }),
            offset: now.getTimezoneOffset() / -60
        },
        utc: {
            name: 'UTC',
            time: now.toUTCString(),
            offset: 0
        }
    };
    
    return {
        timestamp: now.getTime(),
        iso: now.toISOString(),
        local: now.toLocaleString(),
        arabic: now.toLocaleString('ar-SA'),
        year: now.getFullYear(),
        month: now.getMonth() + 1,
        day: now.getDate(),
        hour: now.getHours(),
        minute: now.getMinutes(),
        second: now.getSeconds(),
        dayOfWeek: now.getDay(),
        timezones: timezones,
        unix: Math.floor(now.getTime() / 1000)
    };
}

function convertTime(input, fromFormat = 'iso', toFormat = 'local') {
    let date;
    
    if (fromFormat === 'iso') {
        date = new Date(input);
    } else if (fromFormat === 'timestamp') {
        date = new Date(parseInt(input));
    } else if (fromFormat === 'unix') {
        date = new Date(parseInt(input) * 1000);
    } else {
        date = new Date(input);
    }
    
    let result;
    switch (toFormat) {
        case 'iso':
            result = date.toISOString();
            break;
        case 'arabic':
            result = date.toLocaleString('ar-SA');
            break;
        case 'timestamp':
            result = date.getTime();
            break;
        case 'unix':
            result = Math.floor(date.getTime() / 1000);
            break;
        default:
            result = date.toLocaleString();
    }
    
    return {
        input: input,
        fromFormat: fromFormat,
        toFormat: toFormat,
        result: result,
        date: date
    };
}

function getDateDifference(date1, date2) {
    const d1 = new Date(date1);
    const d2 = new Date(date2);
    const diffMs = Math.abs(d2 - d1);
    
    return {
        milliseconds: diffMs,
        seconds: Math.floor(diffMs / 1000),
        minutes: Math.floor(diffMs / (1000 * 60)),
        hours: Math.floor(diffMs / (1000 * 60 * 60)),
        days: Math.floor(diffMs / (1000 * 60 * 60 * 24)),
        weeks: Math.floor(diffMs / (1000 * 60 * 60 * 24 * 7)),
        date1: d1.toISOString(),
        date2: d2.toISOString(),
        isDate1After: d1 > d2,
        isDate1Before: d1 < d2
    };
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 بايت';
    
    const k = 1024;
    const sizes = ['بايت', 'كيلوبايت', 'ميجابايت', 'جيجابايت'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function getFileInfo(filePath) {
    try {
        const stats = fs.statSync(filePath);
        const ext = path.extname(filePath).toLowerCase();
        
        let fileType = 'غير معروف';
        if (['.txt', '.html', '.htm', '.css', '.js', '.json'].includes(ext)) {
            fileType = 'نصي';
        } else if (['.jpg', '.jpeg', '.png', '.gif', '.bmp'].includes(ext)) {
            fileType = 'صورة';
        } else if (['.pdf'].includes(ext)) {
            fileType = 'PDF';
        } else if (['.mp3', '.wav', '.ogg'].includes(ext)) {
            fileType = 'صوت';
        } else if (['.mp4', '.avi', '.mov'].includes(ext)) {
            fileType = 'فيديو';
        }
        
        return {
            exists: true,
            size: stats.size,
            sizeFormatted: formatFileSize(stats.size),
            created: stats.birthtime,
            modified: stats.mtime,
            accessed: stats.atime,
            isDirectory: stats.isDirectory(),
            isFile: stats.isFile(),
            fileType: fileType,
            extension: ext,
            name: path.basename(filePath)
        };
    } catch (error) {
        return {
            exists: false,
            error: error.message
        };
    }
}

function copyFile(source, destination) {
    return new Promise((resolve, reject) => {
        try {
            fs.copyFileSync(source, destination);
            resolve({
                success: true,
                message: 'تم نسخ الملف بنجاح',
                source: source,
                destination: destination
            });
        } catch (error) {
            reject({
                success: false,
                error: error.message
            });
        }
    });
}

function searchInFiles(directory, searchText) {
    try {
        const files = fs.readdirSync(directory);
        const results = [];
        
        files.forEach(file => {
            const filePath = path.join(directory, file);
            const fileInfo = getFileInfo(filePath);
            
            if (fileInfo.isFile && fileInfo.fileType === 'نصي') {
                try {
                    const content = fs.readFileSync(filePath, 'utf8');
                    if (content.includes(searchText)) {
                        results.push({
                            file: file,
                            path: filePath,
                            matches: content.split(searchText).length - 1
                        });
                    }
                } catch (error) {
                }
            }
        });
        
        return results;
    } catch (error) {
        return [];
    }
}

class RequestHandler {
    constructor(req, res) {
        this.req = req;
        this.res = res;
        this.url = url.parse(req.url, true);
        this.pathname = this.url.pathname;
        this.method = req.method;
        this.headers = req.headers;
    }
    
    sendJson(data, statusCode = 200) {
        this.res.writeHead(statusCode, {
            'Content-Type': 'application/json; charset=utf-8',
            'Access-Control-Allow-Origin': '*',
            'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS'
        });
        this.res.end(JSON.stringify(data, null, 2));
    }
    
    sendText(text, statusCode = 200, contentType = 'text/plain; charset=utf-8') {
        this.res.writeHead(statusCode, {
            'Content-Type': contentType,
            'Access-Control-Allow-Origin': '*'
        });
        this.res.end(text);
    }
    
    sendFile(filePath, contentType = null) {
        try {
            if (!fs.existsSync(filePath)) {
                return this.sendJson({ error: 'الملف غير موجود' }, 404);
            }
            
            const stats = getFileInfo(filePath);
            if (stats.isDirectory) {
                return this.sendJson({ error: 'المسار مجلد وليس ملف' }, 400);
            }
            
            const fileContent = fs.readFileSync(filePath);
            const mimeType = contentType || this.getMimeType(path.extname(filePath));
            
            this.res.writeHead(200, {
                'Content-Type': mimeType,
                'Content-Length': fileContent.length,
                'Access-Control-Allow-Origin': '*'
            });
            
            this.res.end(fileContent);
        } catch (error) {
            this.sendJson({ error: error.message }, 500);
        }
    }
    
    getMimeType(extension) {
        const mimeTypes = {
            '.html': 'text/html',
            '.htm': 'text/html',
            '.css': 'text/css',
            '.js': 'application/javascript',
            '.json': 'application/json',
            '.txt': 'text/plain',
            '.pdf': 'application/pdf',
            '.jpg': 'image/jpeg',
            '.jpeg': 'image/jpeg',
            '.png': 'image/png',
            '.gif': 'image/gif',
            '.mp3': 'audio/mpeg',
            '.mp4': 'video/mp4'
        };
        
        return mimeTypes[extension.toLowerCase()] || 'application/octet-stream';
    }
    
    readBody() {
        return new Promise((resolve, reject) => {
            const decoder = new StringDecoder('utf-8');
            let buffer = '';
            
            this.req.on('data', (data) => {
                buffer += decoder.write(data);
            });
            
            this.req.on('end', () => {
                buffer += decoder.end();
                
                try {
                    const contentType = this.req.headers['content-type'] || '';
                    
                    if (contentType.includes('application/json')) {
                        resolve(JSON.parse(buffer));
                    } else if (contentType.includes('application/x-www-form-urlencoded')) {
                        const params = new URLSearchParams(buffer);
                        const obj = {};
                        for (const [key, value] of params) {
                            obj[key] = value;
                        }
                        resolve(obj);
                    } else {
                        resolve(buffer);
                    }
                } catch (error) {
                    resolve(buffer);
                }
            });
            
            this.req.on('error', reject);
        });
    }
    
    handleFileUpload() {
        return new Promise((resolve, reject) => {
            const boundary = this.req.headers['content-type'].split('=')[1];
            const decoder = new StringDecoder('utf-8');
            let buffer = '';
            const files = [];
            
            this.req.on('data', (chunk) => {
                buffer += decoder.write(chunk);
            });
            
            this.req.on('end', () => {
                buffer += decoder.end();
                
                try {
                    const parts = buffer.split('--' + boundary);
                    
                    for (const part of parts) {
                        if (part.includes('filename=')) {
                            const filenameMatch = part.match(/filename="([^"]+)"/);
                            if (filenameMatch) {
                                const filename = filenameMatch[1];
                                const contentStart = part.indexOf('\r\n\r\n') + 4;
                                const contentEnd = part.lastIndexOf('\r\n');
                                const content = part.substring(contentStart, contentEnd);
                                
                                const safeFilename = Date.now() + '_' + filename.replace(/[^a-zA-Z0-9.]/g, '_');
                                const filePath = path.join(UPLOAD_DIR, safeFilename);
                                fs.writeFileSync(filePath, content);
                                
                                files.push({
                                    filename: safeFilename,
                                    originalName: filename,
                                    path: filePath,
                                    size: Buffer.byteLength(content)
                                });
                            }
                        }
                    }
                    
                    resolve(files);
                } catch (error) {
                    reject(error);
                }
            });
        });
    }
}

async function handleRequest(req, res) {
    const handler = new RequestHandler(req, res);
    
    if (handler.method === 'OPTIONS') {
        handler.res.writeHead(200, {
            'Access-Control-Allow-Origin': '*',
            'Access-Control-Allow-Methods': 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers': 'Content-Type'
        });
        handler.res.end();
        return;
    }
    
    try {
        if (handler.pathname === '/' && handler.method === 'GET') {
            return handler.sendText(`
                <!DOCTYPE html>
                <html lang="ar" dir="rtl">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>مشروع Back End - التعامل مع الملفات والوقت</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; background: #f0f0f0; }
                        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
                        h1 { color: #333; }
                        .endpoint { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 5px; }
                        .method { display: inline-block; padding: 5px 10px; background: #007bff; color: white; border-radius: 3px; margin-right: 10px; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <h1>مشروع Back End - التعامل مع الملفات والوقت</h1>
                        <p><strong>التكليف العملي</strong></p>
                        <p>مشروع يوضح كيفية التعامل مع الملفات والوقت باستخدام مكتبات Node.js المدمجة فقط</p>
                        
                        <h2>نقاط النهاية المتاحة:</h2>
                        
                        <div class="endpoint">
                            <span class="method">GET</span> <strong>/api/time/current</strong> - الوقت الحالي
                        </div>
                        
                        <div class="endpoint">
                            <span class="method">POST</span> <strong>/api/time/convert</strong> - تحويل الوقت
                        </div>
                        
                        <div class="endpoint">
                            <span class="method">GET</span> <strong>/api/files</strong> - عرض الملفات
                        </div>
                        
                        <div class="endpoint">
                            <span class="method">POST</span> <strong>/api/files/upload</strong> - رفع ملف
                        </div>
                        
                        <div class="endpoint">
                            <span class="method">GET</span> <strong>/api/files/:filename</strong> - تحميل ملف
                        </div>
                        
                        <h2>أمثلة على الاستخدام:</h2>
                        <pre>
curl "http://localhost:${PORT}/api/time/current"
curl "http://localhost:${PORT}/api/files"
                        </pre>
                    </div>
                </body>
                </html>
            `, 200, 'text/html');
        }
        
        if (handler.pathname === '/api/time/current' && handler.method === 'GET') {
            const timeInfo = getCurrentTime();
            return handler.sendJson({
                success: true,
                message: 'الوقت الحالي',
                data: timeInfo,
                serverTime: new Date().toISOString()
            });
        }
        
        if (handler.pathname === '/api/time/convert' && handler.method === 'POST') {
            const body = await handler.readBody();
            const result = convertTime(body.input, body.from, body.to);
            return handler.sendJson({
                success: true,
                message: 'تم تحويل الوقت',
                data: result
            });
        }
        
        if (handler.pathname === '/api/time/difference' && handler.method === 'GET') {
            const query = handler.url.query;
            if (query.date1 && query.date2) {
                const diff = getDateDifference(query.date1, query.date2);
                return handler.sendJson({
                    success: true,
                    data: diff
                });
            }
            return handler.sendJson({ error: 'يرجى إدخال date1 و date2' }, 400);
        }
        
        if (handler.pathname === '/api/files' && handler.method === 'GET') {
            try {
                const files = fs.readdirSync(UPLOAD_DIR);
                const fileDetails = files.map(file => {
                    const filePath = path.join(UPLOAD_DIR, file);
                    return getFileInfo(filePath);
                });
                
                return handler.sendJson({
                    success: true,
                    message: 'قائمة الملفات',
                    count: files.length,
                    directory: UPLOAD_DIR,
                    files: fileDetails
                });
            } catch (error) {
                return handler.sendJson({ error: error.message }, 500);
            }
        }
        
        if (handler.pathname === '/api/files/upload' && handler.method === 'POST') {
            try {
                const contentType = handler.req.headers['content-type'] || '';
                
                if (contentType.includes('multipart/form-data')) {
                    const files = await handler.handleFileUpload();
                    return handler.sendJson({
                        success: true,
                        message: 'تم رفع الملف بنجاح',
                        files: files
                    });
                } else {
                    const body = await handler.readBody();
                    
                    if (body.filename && body.content) {
                        const filePath = path.join(UPLOAD_DIR, body.filename);
                        fs.writeFileSync(filePath, body.content);
                        
                        return handler.sendJson({
                            success: true,
                            message: 'تم حفظ الملف',
                            filename: body.filename,
                            path: filePath
                        });
                    } else {
                        return handler.sendJson({ error: 'يرجى إرسال filename و content' }, 400);
                    }
                }
            } catch (error) {
                return handler.sendJson({ error: error.message }, 500);
            }
        }
        
        if (handler.pathname.startsWith('/api/files/') && handler.method === 'GET') {
            const filename = handler.pathname.split('/').pop();
            const filePath = path.join(UPLOAD_DIR, filename);
            
            const info = getFileInfo(filePath);
            if (!info.exists) {
                return handler.sendJson({ error: 'الملف غير موجود' }, 404);
            }
            
            if (handler.url.query.info === 'true') {
                return handler.sendJson({
                    success: true,
                    data: info
                });
            }
            
            if (handler.url.query.content === 'true' && info.fileType === 'نصي') {
                try {
                    const content = fs.readFileSync(filePath, 'utf8');
                    return handler.sendJson({
                        success: true,
                        filename: filename,
                        content: content,
                        info: info
                    });
                } catch (error) {
                    return handler.sendJson({ error: 'لا يمكن قراءة الملف' }, 500);
                }
            }
            
            return handler.sendFile(filePath);
        }
        
        if (handler.pathname.startsWith('/api/files/') && handler.method === 'DELETE') {
            const filename = handler.pathname.split('/').pop();
            const filePath = path.join(UPLOAD_DIR, filename);
            
            try {
                if (fs.existsSync(filePath)) {
                    fs.unlinkSync(filePath);
                    return handler.sendJson({
                        success: true,
                        message: 'تم حذف الملف',
                        filename: filename
                    });
                } else {
                    return handler.sendJson({ error: 'الملف غير موجود' }, 404);
                }
            } catch (error) {
                return handler.sendJson({ error: error.message }, 500);
            }
        }
        
        return handler.sendJson({
            error: 'الصفحة غير موجودة',
            path: handler.pathname,
            method: handler.method
        }, 404);
        
    } catch (error) {
        console.error('Error:', error);
        return handler.sendJson({
            error: 'خطأ في السيرفر',
            message: error.message
        }, 500);
    }
}

const server = http.createServer(handleRequest);

server.listen(PORT, () => {
    console.log(`السيرفر يعمل على المنفذ ${PORT}`);
});

server.on('error', (error) => {
    console.error('خطأ في السيرفر:', error);
});

process.on('SIGINT', () => {
    console.log('إيقاف السيرفر...');
    server.close(() => {
        console.log('تم إيقاف السيرفر بنجاح');
        process.exit(0);
    });
});
