pipeline {
    agent any
    
    environment {
        IMAGE = 'nielldd/pendekin-app'
        TAG = "${env.BUILD_NUMBER}"
        DOCKER_BUILDKIT = '1'
        COMPOSE = '"C:\\ProgramData\\Docker\\bin\\docker-compose.exe"'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
                echo '✅ Kode berhasil di-checkout'
            }
        }
        
        stage('Test') {
            steps {
                echo '🧪 Menjalankan test di container (Stage: test)...'
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials', usernameVariable: 'USER', passwordVariable: 'PASS')]) {
                    bat "echo %PASS%| docker login -u %USER% --password-stdin"
                }
                bat "docker build --target test -t %IMAGE%:test ."
                bat "docker run --rm %IMAGE%:test"
            }
        }
        
        stage('Build Image') {
            steps {
                echo '🔨 Building production image (Stage: runtime)...'
                bat "docker build --target runtime -t %IMAGE%:%TAG% -t %IMAGE%:latest ."
            }
        }
        
        stage('Push Image') {
            steps {
                echo '📤 Push ke Docker Hub...'
                withCredentials([usernamePassword(credentialsId: 'dockerhub-credentials', usernameVariable: 'USER', passwordVariable: 'PASS')]) {
                    bat "echo %PASS%| docker login -u %USER% --password-stdin"
                    bat "docker push %IMAGE%:%TAG%"
                    bat "docker push %IMAGE%:latest"
                    bat "docker logout"
                }
            }
        }
        
        stage('Deploy') {
            steps {
                echo '🚀 Deploy via Docker Compose...'
                withCredentials([
                    string(credentialsId: 'db-password', variable: 'DB_PASSWORD'),
                    string(credentialsId: 'db-root-password', variable: 'DB_ROOT_PASSWORD')
                ]) {
                    bat "%COMPOSE% pull app"
                    bat "%COMPOSE% up -d"
                }
                echo '⏳ Menunggu container siap...'
                bat "ping -n 21 127.0.0.1 > NUL"
            }
        }
                
        stage('Smoke Test') {
            steps {
                echo '🔍 Smoke Test di port 8090...'
                retry(10) {
                    sleep 5
                bat "curl -fsS http://localhost:8090/up"
                }
                script {
                    def code = bat(
                        script: "@curl -s -o NUL -w %%{http_code} http://localhost:8090/r/test123", 
                        returnStdout: true
                    ).trim()
                    
                    if (code == '302' || code == '200') {
                        echo "✅ Tantangan K01 OK: Redirect menghasilkan status ${code}"
                    } else {
                        error("❌ Tantangan K01 Gagal: Expected 302/200, got ${code}")
                    }
                }
            }
        }
    }
    
    post {
        success {
            echo '🎉 Pipeline SUKSES: Pendekin ter-deploy dengan aman!'
        }
        failure {
            echo '❌ Pipeline GAGAL: Cek log stage yang berwarna merah.'
        }
        always {
            echo '📊 Membersihkan image test...'
            bat "docker rmi %IMAGE%:test || exit 0"
        }
    }
}
