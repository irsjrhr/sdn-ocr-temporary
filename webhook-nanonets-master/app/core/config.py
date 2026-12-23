from pydantic_settings import BaseSettings

class Settings(BaseSettings):
    PROJECT_NAME: str = "Webhook Service"
    API_STR: str = "/api/v1"
    MASTER_API_KEY: str
    STORAGE_DRIVER: str = "local"
    STORAGE_PATH: str = "./data"
    MINIO_ENDPOINT: str = ""
    MINIO_ACCESS_KEY: str = ""
    MINIO_SECRET_KEY: str = ""
    MINIO_BUCKET: str = ""
    MINIO_SECURE: bool = False
    MINIO_PREFIX: str = ""
    DATABASE_URL: str = "sqlite:///./sql_app.db"

    class Config:
        env_file = ".env"

settings = Settings()
