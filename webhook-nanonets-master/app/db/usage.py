from sqlalchemy.orm import Session
from app.db import models


def get_or_create_usage_stats(db: Session) -> models.UsageStat:
    stats = db.query(models.UsageStat).filter(models.UsageStat.id == 1).first()
    if stats:
        return stats

    stats = models.UsageStat(
        id=1,
        total_api_keys=db.query(models.APIKey).count(),
        total_webhooks_received=0,
    )
    db.add(stats)
    db.commit()
    db.refresh(stats)
    return stats


def sync_api_key_usage(db: Session) -> models.UsageStat:
    stats = get_or_create_usage_stats(db)
    stats.total_api_keys = db.query(models.APIKey).count()
    db.add(stats)
    db.commit()
    db.refresh(stats)
    return stats


def increment_webhook_usage(db: Session) -> models.UsageStat:
    stats = get_or_create_usage_stats(db)
    stats.total_webhooks_received += 1
    db.add(stats)
    db.commit()
    db.refresh(stats)
    return stats
